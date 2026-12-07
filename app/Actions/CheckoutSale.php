<?php

namespace App\Actions;

use App\Exceptions\PosTransactionException;
use App\Models\CashDrawer;
use App\Models\Price;
use App\Models\Product;
use App\Models\SalesTransaction;
use App\Models\SalesTransactionDetail;
use App\Models\SellingPrice;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * One POS sale: locks stock, prices every line from the database, takes the payment (cash into
 * the drawer, or the member's simpanan wallet) and records the stock movements. Used by the
 * Kasir page and the demo seeder.
 */
class CheckoutSale
{
    /**
     * Price at a location: the list price, the discount % set on the Harga Jual page, and the
     * unit price actually charged.
     *
     * @return array{base: float, discount_pct: float, price: float}
     */
    public static function priceAt(Product $product, ?int $locationId): array
    {
        $sellingPrice = $locationId
            ? SellingPrice::where('product_id', $product->product_id)->where('location_id', $locationId)->first()
            : null;

        $base = (float) ($sellingPrice->selling_price ?? $product->selling_price ?? 0);
        // Clamp: the form allows 0-100, but never trust stored data to stay in range.
        $pct = min(100, max(0, (float) ($sellingPrice->discount ?? 0)));

        return ['base' => $base, 'discount_pct' => $pct, 'price' => round($base * (100 - $pct) / 100, 2)];
    }

    /**
     * @param  array<int, array{product_id: mixed, quantity: mixed}>  $cart  only id and quantity are used
     * @param  string  $method  cash | wallet
     * @param  int  $cashReceived  cash handed over; 0 means exact money
     *
     * @throws PosTransactionException with a message for the cashier
     * @throws \Bavix\Wallet\Exceptions\InsufficientFunds|\Bavix\Wallet\Exceptions\BalanceIsEmpty
     */
    public static function handle(CashDrawer $drawer, array $cart, string $method, ?User $customer, int $cashReceived, User $cashier): SalesTransaction
    {
        if ($cart === []) {
            throw new PosTransactionException('Keranjang kosong!');
        }
        if (!in_array($method, ['cash', 'wallet'], true)) {
            throw new PosTransactionException('Metode pembayaran tidak valid.');
        }
        if ($method === 'wallet' && !$customer) {
            throw new PosTransactionException('Pilih pelanggan untuk transaksi wallet.');
        }

        return DB::transaction(function () use ($drawer, $cart, $method, $customer, $cashReceived, $cashier) {
            $locationId = $drawer->location_id;

            // Sorted by product_id so concurrent checkouts lock stock rows in the same order (no deadlock).
            $items = [];
            $stocks = [];
            foreach (collect($cart)->sortBy('product_id') as $cartItem) {
                $quantity = filter_var($cartItem['quantity'] ?? null, FILTER_VALIDATE_INT);
                if ($quantity === false || $quantity < 1) {
                    throw new PosTransactionException('Jumlah barang di keranjang tidak valid.');
                }

                $product = Product::where('is_active', true)->find($cartItem['product_id'] ?? null);
                if (!$product) {
                    throw new PosTransactionException('Ada produk di keranjang yang tidak ditemukan atau tidak aktif.');
                }

                // Lock the stock row so two cashiers cannot sell the same last unit.
                $stock = Stock::where('product_id', $product->product_id)
                    ->where('location_id', $locationId)
                    ->lockForUpdate()
                    ->first();
                if (!$stock || $stock->current_stock < $quantity) {
                    throw new PosTransactionException("Stok {$product->product_name} tidak mencukupi.");
                }

                $stocks[$product->product_id] = $stock;
                $price = self::priceAt($product, $locationId);
                $items[] = ['product_id' => $product->product_id, 'quantity' => $quantity, 'base' => $price['base'], 'price' => $price['price']];
            }

            // sub_total is before discount; the detail rows store the discounted unit price
            // actually charged, so their total_price adds up to total_amount.
            $subTotal = collect($items)->sum(fn ($item) => $item['base'] * $item['quantity']);
            $total = collect($items)->sum(fn ($item) => $item['price'] * $item['quantity']);

            $paid = $total;
            if ($method === 'cash') {
                if ($cashReceived > 0 && $cashReceived < $total) {
                    throw new PosTransactionException('Uang pembeli kurang dari total belanja.');
                }
                $paid = max($cashReceived, $total);
            }

            $simpananWallet = null;
            if ($method === 'wallet') {
                $simpananWallet = $customer->getWallet('simpanan');
                if (!$simpananWallet || $simpananWallet->balance < $total) {
                    throw new PosTransactionException('Saldo simpanan pelanggan tidak mencukupi.');
                }
            }

            $transaction = SalesTransaction::create([
                'transaction_number' => 'TRX-' . now()->format('Ymd') . '-' . Str::random(6),
                'user_id' => $customer?->user_id,
                'cashier_id' => $cashier->user_id,
                'drawer_id' => $drawer->drawer_id,
                'transaction_date' => today(),
                'transaction_time' => now()->format('H:i:s'),
                'sub_total' => $subTotal,
                'discount' => $subTotal - $total,
                'total_amount' => $total,
                'amount_paid' => $paid,
                'change_amount' => $paid - $total,
                'payment_method' => $method,
                'status' => 'completed',
            ]);

            foreach ($items as $item) {
                $costPrice = Price::where('product_id', $item['product_id'])
                    ->where('location_id', $locationId)
                    ->value('average_price');

                SalesTransactionDetail::create([
                    'transaction_id' => $transaction->transaction_id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'selling_price' => $item['price'],
                    'average_price' => $costPrice,
                    'total_price' => $item['price'] * $item['quantity'],
                ]);

                $stocks[$item['product_id']]->decrement('current_stock', $item['quantity']);

                StockMovement::create([
                    'product_id' => $item['product_id'],
                    'location_id' => $locationId,
                    'movement_type' => 'out',
                    'quantity' => $item['quantity'],
                    'average_price' => $costPrice,
                    'reference_type' => 'sales',
                    'reference_id' => $transaction->transaction_id,
                    'movement_date' => today(),
                    'created_by' => $cashier->user_id,
                ]);
            }

            if ($method === 'cash') {
                $drawer->increment('total_sales', $total);
            } else {
                $simpananWallet->withdraw($total, ['description' => 'Pembelian di POS', 'reference_id' => $transaction->transaction_id]);
            }

            return $transaction;
        });
    }
}
