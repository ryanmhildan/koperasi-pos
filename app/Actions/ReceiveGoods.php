<?php

namespace App\Actions;

use App\Models\GoodReceiptNote;
use App\Models\Price;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Goods received at a location (GRN): adds stock, updates the weighted average cost and
 * records a stock movement per line. Used by the Penerimaan Barang page and the demo seeder.
 */
class ReceiveGoods
{
    /**
     * @param  array<int, array{product_id: int, quantity: int, price: float|int}>  $items
     */
    public static function handle(int $locationId, string $receiptDate, ?string $referenceNumber, array $items, User $by): GoodReceiptNote
    {
        return DB::transaction(function () use ($locationId, $receiptDate, $referenceNumber, $items, $by) {
            $grn = GoodReceiptNote::create([
                'location_id' => $locationId,
                'receipt_date' => $receiptDate,
                'reference_number' => $referenceNumber,
                'created_by' => $by->user_id,
            ]);

            foreach ($items as $item) {
                $grn->details()->create([
                    'product_id' => $item['product_id'],
                    'location_id' => $locationId,
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'total_price' => $item['quantity'] * $item['price'],
                ]);

                $stock = Stock::firstOrCreate(
                    ['product_id' => $item['product_id'], 'location_id' => $locationId],
                    ['current_stock' => 0, 'last_updated' => now()]
                );
                $price = Price::firstOrCreate(
                    ['product_id' => $item['product_id'], 'location_id' => $locationId],
                    ['average_price' => 0]
                );

                // Weighted average cost over the stock already there and the new goods.
                $totalStock = $stock->current_stock + $item['quantity'];
                $newAverage = $totalStock > 0
                    ? (($stock->current_stock * $price->average_price) + ($item['quantity'] * $item['price'])) / $totalStock
                    : $item['price'];

                $price->average_price = $newAverage;
                $price->save();

                $product = Product::find($item['product_id']);
                if ($product) {
                    $product->selling_price = $newAverage;
                    $product->save();
                }

                $stock->increment('current_stock', $item['quantity']);
                $stock->touch('last_updated');

                StockMovement::create([
                    'product_id' => $item['product_id'],
                    'location_id' => $locationId,
                    'movement_type' => 'in',
                    'quantity' => $item['quantity'],
                    'average_price' => $newAverage,
                    'reference_type' => 'purchase',
                    'reference_id' => $grn->grn_id,
                    'movement_date' => $receiptDate,
                    'created_by' => $by->user_id,
                ]);
            }

            return $grn;
        });
    }
}
