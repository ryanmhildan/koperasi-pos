<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\{Product, SalesTransaction, SalesTransactionDetail, CashDrawer, Stock, Price, Location, SellingPrice, StockMovement};
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Bavix\Wallet\Exceptions\BalanceIsEmpty;
use Bavix\Wallet\Exceptions\InsufficientFunds;
use Illuminate\Support\Str;
use App\Exceptions\PosTransactionException;

class PosKasir extends Component
{
    public $search = '';
    public $cart = [];
    public $total = 0;
    public $cashReceived = 0;
    public $change = 0;
    /** For "Cetak ulang struk" after a sale. */
    public $lastTransactionId = null;
    public $cashDrawer;
    public $products;
    public $customer_search = '';
    public $searched_customers = [];
    public $selected_customer = null;
    public $customer_wallet_info = null;

    public $confirmingTransaction = false;
    public $transactionType = '';
    public $confirmingCloseShift = false;
    public $showTransactionHistoryModal = false; // New property

    // Properties from CashDrawer
    public $opening_balance = 0;
    public $location_id;
    public $locations = [];

    protected $listeners = ['transactionVoided' => '$refresh']; // Listen for voided event from child component

    protected function rules()
    {
        return [
            'cart.*.quantity' => 'required|integer|min:1',
            'opening_balance' => 'required|numeric|min:0',
            'location_id' => 'required|exists:locations,location_id',
        ];
    }

    public function mount()
    {
        $this->locations = Location::where('is_active', true)->get();
        $this->showTransactionHistoryModal = false; // Always start with the modal closed
    }

    public function openTransactionHistoryModal()
    {
        $this->showTransactionHistoryModal = true;
        $this->dispatch('history-modal-render-ready');
    }

    public function closeTransactionHistoryModal()
    {
        $this->showTransactionHistoryModal = false;
        $this->dispatch('close-modal', 'transaction-history-modal');
    }

    public function updatedCustomerSearch($value)
    {
        if (strlen($value) < 2) {
            $this->searched_customers = [];
            return;
        }

        $this->searched_customers = \App\Models\User::where(function ($query) use ($value) {
            $query->where('full_name', 'ilike', '%'.$value.'%')
                  ->orWhere('nrp', 'ilike', '%'.$value.'%');
        })
        ->limit(5)
        ->get();
    }

    public function selectCustomer($userId)
    {
        $this->selected_customer = \App\Models\User::find($userId);
        $this->customer_search = '';
        $this->searched_customers = [];

        $simpananWallet = $this->selected_customer->getWallet('simpanan');
        if ($simpananWallet) {
            $this->customer_wallet_info = 'Saldo Simpanan: Rp ' . number_format($simpananWallet->balance, 0, ',', '.');
        } else {
            $this->customer_wallet_info = 'Tidak ada wallet simpanan.';
        }
    }

    public function clearCustomer()
    {
        $this->selected_customer = null;
        $this->customer_wallet_info = null;
    }


    public function openShift()
    {
        $this->validate([
            'opening_balance' => 'required|numeric|min:0',
            'location_id' => 'required|exists:locations,location_id',
        ]);

        if ($this->cashDrawer) {
            session()->flash('error', 'Anda sudah memiliki shift yang aktif.');
            return;
        }

        $this->cashDrawer = CashDrawer::create([
            'user_id' => Auth::id(),
            'location_id' => $this->location_id,
            'opening_balance' => $this->opening_balance,
            'shift_date' => today(),
            'shift_start' => now(),
            'status' => 'open',
        ]);

        session()->flash('success', 'Shift berhasil dibuka. Selamat bekerja!');
        $this->reset('opening_balance', 'location_id');
        $this->showTransactionHistoryModal = false; // Ensure modal is closed
        $this->loadProducts();
    }

    public function confirmCloseShift()
    {
        $this->confirmingCloseShift = true;
        $this->dispatch('open-modal', 'confirm-close-shift');
    }

    public function closeShift()
    {
        if (!$this->cashDrawer) {
            session()->flash('error', 'Tidak ada shift yang aktif untuk ditutup.');
            return;
        }

        // Cash actually in the drawer: cancelled sales gave their money back.
        $totalSales = SalesTransaction::where('drawer_id', $this->cashDrawer->drawer_id)
            ->where('payment_method', 'cash')
            ->where('status', 'completed')
            ->sum('total_amount');

        $closing_balance = $this->cashDrawer->opening_balance + $totalSales;

        $this->cashDrawer->update([
            'shift_end' => now(),
            'closing_balance' => $closing_balance,
            'status' => 'closed',
        ]);

        session()->flash('success', 'Shift berhasil ditutup.');
        $this->cashDrawer = null; // Refresh the active drawer status
        $this->showTransactionHistoryModal = false; // Ensure modal is closed
        $this->confirmingCloseShift = false;
        $this->dispatch('close-modal', 'confirm-close-shift');
    }

    public function loadProducts()
    {
        if (!$this->cashDrawer) {
            return;
        }

        $products = Product::with(['category', 'unit'])
            ->where('is_active', true)
            ->whereHas('stocks', function ($query) {
                $query->where('location_id', $this->cashDrawer->location_id)
                      ->where('current_stock', '>', 0);
            })
            ->when($this->search, function($q) {
                $q->where('product_name', 'ilike', '%' . $this->search . '%')
                  ->orWhere('product_code', 'ilike', '%' . $this->search . '%')
                  ->orWhere('barcode', 'ilike', '%' . $this->search . '%');
            })
            ->limit(20)
            ->get();

        // Convert the Eloquent collection to a plain array to prevent hydration issues
        $this->products = $products->map(function ($product) {
            $price = $this->priceFor($product);

            return [
                'product_id' => $product->product_id,
                'product_name' => $product->product_name,
                'category_name' => $product->category->category_name ?? '',
                'location_selling_price' => $price['price'],
                'base_price' => $price['base'],
                'discount_pct' => $price['discount_pct'],
                'barcode' => $product->barcode, // Ensure barcode is included for keyboard navigation
                'product_code' => $product->product_code, // Ensure product_code is included
            ];
        })->toArray();
    }

    /**
     * Price at this drawer's location: the list price, the discount % set on the
     * Harga Jual page, and the unit price actually charged.
     *
     * @return array{base: float, discount_pct: float, price: float}
     */
    private function priceFor(Product $product): array
    {
        $sellingPrice = $this->cashDrawer
            ? SellingPrice::where('product_id', $product->product_id)
                ->where('location_id', $this->cashDrawer->location_id)
                ->first()
            : null;

        $base = (float) ($sellingPrice->selling_price ?? $product->selling_price ?? 0);
        // Clamp: the form allows 0-100, but never trust stored data to stay in range.
        $pct = min(100, max(0, (float) ($sellingPrice->discount ?? 0)));

        return [
            'base' => $base,
            'discount_pct' => $pct,
            'price' => round($base * (100 - $pct) / 100, 2),
        ];
    }

    private function checkStock($productId, $quantity)
    {
        $stock = Stock::where('product_id', $productId)
                      ->where('location_id', $this->cashDrawer->location_id)
                      ->first();

        if (!$stock || $stock->current_stock < $quantity) {
            session()->flash('error', 'Stok tidak mencukupi untuk produk ini.');
            $this->showTransactionHistoryModal = false;
            return false;
        }

        return true;
    }

    public function addToCart($productId)
    {
        $product = Product::where('is_active', true)->find($productId);
        if (!$product) {
            session()->flash('error', 'Produk tidak ditemukan atau tidak aktif.');
            return;
        }

        $currentQuantityInCart = $this->cart[$productId]['quantity'] ?? 0;

        if (!$this->checkStock($productId, $currentQuantityInCart + 1)) {
            return;
        }

        if (isset($this->cart[$productId])) {
            $this->cart[$productId]['quantity']++;
        } else {
            // Display only: processTransaction() re-reads the price from the database.
            $price = $this->priceFor($product);
            $this->cart[$productId] = [
                'product_id' => $product->product_id,
                'name' => $product->product_name,
                'base_price' => $price['base'],
                'discount_pct' => $price['discount_pct'],
                'price' => $price['price'],
                'quantity' => 1,
            ];
        }

        $this->calculateTotal();
    }

    public function increaseQuantity($productId)
    {
        if (isset($this->cart[$productId])) {
            $newQuantity = $this->cart[$productId]['quantity'] + 1;
            
            if (!$this->checkStock($productId, $newQuantity)) {
                return;
            }
            
            $this->cart[$productId]['quantity'] = $newQuantity;
            $this->calculateTotal();
        }
    }

    public function decreaseQuantity($productId)
    {
        if (isset($this->cart[$productId])) {
            $this->cart[$productId]['quantity']--;
            if ($this->cart[$productId]['quantity'] <= 0) {
                unset($this->cart[$productId]);
            }
            $this->calculateTotal();
        }
    }

    public function calculateTotal()
    {
        $this->total = collect($this->cart)->sum(function($item) {
            return $item['price'] * $item['quantity'];
        });
        $this->calculateChange();
    }

    public function updatedCashReceived($value)
    {
        $this->calculateChange();
    }

    public function calculateChange()
    {
        $cash = floatval($this->cashReceived);
        if ($cash > 0) {
            $this->change = $cash - $this->total;
        } else {
            $this->change = 0;
        }
    }

    public function confirmTransaction($type)
    {
        $this->transactionType = $type;
        $this->confirmingTransaction = true;
        $this->dispatch('open-modal', 'confirm-transaction');
    }

    public function processTransaction()
    {
        if (empty($this->cart)) {
            session()->flash('error', 'Keranjang kosong!');
            return;
        }

        if (!$this->cashDrawer || !$this->cashDrawer->location_id) {
            session()->flash('error', 'Tidak ada shift/lokasi aktif!');
            return;
        }

        if (!in_array($this->transactionType, ['cash', 'wallet'], true)) {
            session()->flash('error', 'Metode pembayaran tidak valid.');
            return;
        }

        if ($this->transactionType === 'wallet' && !$this->selected_customer) {
            session()->flash('error', 'Pilih pelanggan untuk transaksi wallet.');
            return;
        }

        try {
            $transaction = DB::transaction(function () {
                $locationId = $this->cashDrawer->location_id;

                // $this->cart lives in the browser and can be edited there, so only the
                // product id and quantity are taken from it. Name and price come from the database.
                // Sorted by product_id so concurrent checkouts lock stock rows in the same order (no deadlock).
                $items = [];
                $stocks = [];
                foreach (collect($this->cart)->sortBy('product_id') as $cartItem) {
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
                    $price = $this->priceFor($product);
                    $items[] = [
                        'product_id' => $product->product_id,
                        'quantity' => $quantity,
                        'base' => $price['base'],
                        'price' => $price['price'],
                    ];
                }

                // sub_total is before discount; the detail rows store the discounted unit price
                // actually charged, so their total_price adds up to total_amount.
                $subTotal = collect($items)->sum(fn ($item) => $item['base'] * $item['quantity']);
                $this->total = collect($items)->sum(fn ($item) => $item['price'] * $item['quantity']);

                // Cash: what the customer handed over. Empty means exact money (uang pas).
                $paid = $this->total;
                if ($this->transactionType === 'cash') {
                    $received = (int) round((float) $this->cashReceived);
                    if ($received > 0 && $received < $this->total) {
                        throw new PosTransactionException('Uang pembeli kurang dari total belanja.');
                    }
                    $paid = max($received, $this->total);
                }

                $simpananWallet = null;
                if ($this->transactionType === 'wallet') {
                    $simpananWallet = $this->selected_customer->getWallet('simpanan');
                    if (!$simpananWallet || $simpananWallet->balance < $this->total) {
                        throw new PosTransactionException('Saldo simpanan pelanggan tidak mencukupi.');
                    }
                }

                $transaction = SalesTransaction::create([
                    'transaction_number' => 'TRX-' . date('Ymd') . '-' . Str::random(6),
                    'user_id' => $this->selected_customer->user_id ?? null,
                    'cashier_id' => auth()->id(),
                    'drawer_id' => $this->cashDrawer->drawer_id,
                    'transaction_date' => today(),
                    'transaction_time' => now()->format('H:i:s'),
                    'sub_total' => $subTotal,
                    'discount' => $subTotal - $this->total,
                    'total_amount' => $this->total,
                    'amount_paid' => $paid,
                    'change_amount' => $paid - $this->total,
                    'payment_method' => $this->transactionType,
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
                        'created_by' => auth()->id(),
                    ]);
                }

                if ($this->transactionType === 'cash') {
                    $this->cashDrawer->increment('total_sales', $this->total);
                } elseif ($simpananWallet) {
                    $simpananWallet->withdraw($this->total, ['description' => 'Pembelian di POS', 'reference_id' => $transaction->transaction_id]);
                }

                return $transaction;
            });
        } catch (PosTransactionException $e) {
            session()->flash('error', $e->getMessage());
            $this->loadProducts();
            return;
        } catch (InsufficientFunds|BalanceIsEmpty $e) {
            session()->flash('error', 'Saldo simpanan pelanggan tidak mencukupi.');
            return;
        } catch (\Throwable $e) {
            report($e);
            session()->flash('error', 'Transaksi gagal diproses, tidak ada data yang tersimpan. Silakan coba lagi.');
            return;
        }

        $this->reset(['cart', 'total', 'search', 'cashReceived', 'change', 'selected_customer']);
        $this->loadProducts();

        session()->flash('success', 'Transaksi berhasil! No: ' . $transaction->transaction_number);
        $this->lastTransactionId = $transaction->transaction_id;
        // The page prints it in a hidden frame when "Cetak struk otomatis" is on.
        $this->dispatch('receipt-ready', url: route('pos.receipt', $transaction));
        $this->confirmingTransaction = false;
        $this->dispatch('close-modal', 'confirm-transaction');
    }

    public function updated($propertyName)
    {
        if ($propertyName === 'search') {
            $this->loadProducts();
        }
    }

    public function render()
    {
        $this->cashDrawer = CashDrawer::where('user_id', auth()->id())
            ->where('status', 'open')
            ->latest()
            ->first();

        // If a drawer is found but it has no location, treat it as invalid.
        if ($this->cashDrawer && !$this->cashDrawer->location_id) {
            $this->cashDrawer = null;
            session()->flash('error', 'Shift Anda saat ini tidak memiliki lokasi. Harap tutup shift dan buka yang baru dengan memilih lokasi.');
        }

        if ($this->products === null && $this->cashDrawer) {
            $this->loadProducts();
        }

        return view('livewire.pos-kasir');
    }
}