<?php

namespace Tests\Feature;

use App\Livewire\PosKasir;
use App\Models\CashDrawer;
use App\Models\Location;
use App\Models\Product;
use App\Models\SalesTransaction;
use App\Models\SalesTransactionDetail;
use App\Models\SellingPrice;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\User;
use Livewire\Livewire;
use Livewire\Features\SupportTesting\Testable;
use Tests\TestCase;

/**
 * Checkout must be all-or-nothing: a sale either saves its transaction, stock change,
 * drawer total and wallet withdrawal together, or saves none of them.
 *
 * Each test rebuilds the database with migrate:fresh instead of using RefreshDatabase:
 * RefreshDatabase wraps each test in an outer transaction, which would hide whether checkout
 * commits or rolls back, and Bavix Wallet only applies balance changes when the outermost
 * transaction commits. DatabaseMigrations is not used either, because it rolls back every
 * migration after each test and several down() methods in this project fail on real data.
 *
 * WARNING: this wipes the database configured for the test run. See README > Pengujian.
 */
class PosCheckoutTest extends TestCase
{
    private Product $product;
    private Location $location;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') !== 'pgsql') {
            $this->markTestSkipped('Migrations require PostgreSQL.');
        }

        $this->artisan('migrate:fresh', ['--seed' => true]);

        $this->product = Product::firstOrFail();
        $this->location = Location::firstOrFail();
    }

    protected function tearDown(): void
    {
        // These tests commit for real (wallet balances only apply on commit), so leave an empty
        // schema behind: test classes that run later and seed inside a transaction would
        // otherwise collide with this seed data.
        if (config('database.default') === 'pgsql') {
            $this->artisan('migrate:fresh');
        }

        parent::tearDown();
    }

    private function setPrice(float $price): void
    {
        SellingPrice::updateOrCreate(
            ['product_id' => $this->product->product_id, 'location_id' => $this->location->location_id],
            ['selling_price' => $price, 'average_price' => 0, 'discount' => 0]
        );
    }

    private function openShift(int $stock): Testable
    {
        $this->setPrice(1000);
        Stock::updateOrCreate(
            ['product_id' => $this->product->product_id, 'location_id' => $this->location->location_id],
            ['current_stock' => $stock, 'last_updated' => now()]
        );

        return Livewire::actingAs(User::where('nrp', '002')->firstOrFail())
            ->test(PosKasir::class)
            ->set('location_id', $this->location->location_id)
            ->set('opening_balance', 100000)
            ->call('openShift');
    }

    private function currentStock(): int
    {
        return (int) Stock::where('product_id', $this->product->product_id)
            ->where('location_id', $this->location->location_id)
            ->value('current_stock');
    }

    private function drawerSales(): float
    {
        return (float) CashDrawer::where('status', 'open')->value('total_sales');
    }

    public function test_cash_sale_saves_transaction_stock_and_drawer_total(): void
    {
        $pos = $this->openShift(stock: 5);

        $pos->call('addToCart', $this->product->product_id)
            ->call('addToCart', $this->product->product_id)
            ->call('confirmTransaction', 'cash')
            ->call('processTransaction')
            ->assertDispatched('toast', fn ($e, $p) => str_contains($p['message'], 'Transaksi berhasil'));

        $this->assertSame(1, SalesTransaction::count());
        $this->assertSame(3, $this->currentStock());
        $this->assertEquals(2000, $this->drawerSales());
    }

    public function test_sale_exceeding_stock_is_rejected_without_saving(): void
    {
        $pos = $this->openShift(stock: 1);

        // Simulates stock sold elsewhere after the item was added to this cart.
        $pos->call('addToCart', $this->product->product_id)
            ->set("cart.{$this->product->product_id}.quantity", 3)
            ->call('confirmTransaction', 'cash')
            ->call('processTransaction')
            ->assertDispatched('toast', fn ($e, $p) => str_contains($p['message'], 'tidak mencukupi'));

        $this->assertSame(0, SalesTransaction::count());
        $this->assertSame(1, $this->currentStock());
    }

    public function test_failure_midway_rolls_back_everything(): void
    {
        $pos = $this->openShift(stock: 5);

        // Fails after the sales transaction and stock decrement were already written.
        StockMovement::creating(fn () => throw new \RuntimeException('simulated failure'));

        $pos->call('addToCart', $this->product->product_id)
            ->call('confirmTransaction', 'cash')
            ->call('processTransaction')
            ->assertDispatched('toast', fn ($e, $p) => str_contains($p['message'], 'tidak ada data yang tersimpan'));

        $this->assertSame(0, SalesTransaction::count());
        $this->assertSame(0, StockMovement::count());
        $this->assertSame(5, $this->currentStock());
        $this->assertEquals(0, $this->drawerSales());
    }

    public function test_wallet_sale_withdraws_balance_and_rejects_when_insufficient(): void
    {
        $member = User::where('nrp', '101')->firstOrFail();
        $wallet = $member->getWallet('simpanan')
            ?? $member->createWallet(['name' => 'Simpanan', 'slug' => 'simpanan']);
        $wallet->deposit(1500);
        $startBalance = (int) $wallet->fresh()->balance;

        $pos = $this->openShift(stock: 5);

        $pos->call('selectCustomer', $member->user_id)
            ->call('addToCart', $this->product->product_id)
            ->call('confirmTransaction', 'wallet')
            ->call('processTransaction')
            ->assertDispatched('toast', fn ($e, $p) => str_contains($p['message'], 'Transaksi berhasil'));

        $this->assertSame($startBalance - 1000, (int) $member->getWallet('simpanan')->fresh()->balance);
        $this->assertSame(4, $this->currentStock());

        $this->setPrice($startBalance);
        $pos->call('selectCustomer', $member->user_id)
            ->call('addToCart', $this->product->product_id)
            ->call('confirmTransaction', 'wallet')
            ->call('processTransaction')
            ->assertDispatched('toast', fn ($e, $p) => str_contains($p['message'], 'Saldo simpanan pelanggan tidak mencukupi'));

        $this->assertSame(1, SalesTransaction::count());
        $this->assertSame(4, $this->currentStock());
        $this->assertSame($startBalance - 1000, (int) $member->getWallet('simpanan')->fresh()->balance);
    }

    public function test_discount_from_selling_price_is_applied_at_checkout(): void
    {
        $pos = $this->openShift(stock: 5);
        SellingPrice::where('product_id', $this->product->product_id)
            ->where('location_id', $this->location->location_id)
            ->update(['discount' => 10]); // 10% off Rp 1.000

        $pos->call('addToCart', $this->product->product_id)
            ->call('addToCart', $this->product->product_id)
            ->assertSet('total', 1800)
            ->assertSee('Hemat (diskon)')
            // A discount edited in the browser is ignored, like the price.
            ->set("cart.{$this->product->product_id}.discount_pct", 100)
            ->call('confirmTransaction', 'cash')
            ->call('processTransaction')
            ->assertDispatched('toast', fn ($e, $p) => str_contains($p['message'], 'Transaksi berhasil'));

        $transaction = SalesTransaction::firstOrFail();
        $this->assertEquals(2000, $transaction->sub_total);
        $this->assertEquals(200, $transaction->discount);
        $this->assertEquals(1800, $transaction->total_amount);
        $this->assertEquals(900, SalesTransactionDetail::value('selling_price'));
        $this->assertEquals(1800, SalesTransactionDetail::value('total_price'));
        $this->assertEquals(1800, $this->drawerSales());
    }

    public function test_price_edited_in_browser_is_ignored(): void
    {
        $pos = $this->openShift(stock: 5);

        // The cart is a public Livewire property, so the browser can rewrite its price.
        $pos->call('addToCart', $this->product->product_id)
            ->set("cart.{$this->product->product_id}.price", 1)
            ->set('total', 1)
            ->call('confirmTransaction', 'cash')
            ->call('processTransaction')
            ->assertDispatched('toast', fn ($e, $p) => str_contains($p['message'], 'Transaksi berhasil'));

        $this->assertEquals(1000, SalesTransaction::value('total_amount'));
        $this->assertEquals(1000, SalesTransactionDetail::value('selling_price'));
        $this->assertEquals(1000, $this->drawerSales());
    }

    public function test_invalid_quantity_or_payment_method_is_rejected(): void
    {
        $pos = $this->openShift(stock: 5);
        $pos->call('addToCart', $this->product->product_id);

        foreach ([-2, 0, 1.5, 'abc'] as $quantity) {
            $pos->set("cart.{$this->product->product_id}.quantity", $quantity)
                ->call('confirmTransaction', 'cash')
                ->call('processTransaction')
                ->assertDispatched('toast', fn ($e, $p) => str_contains($p['message'], 'Jumlah barang di keranjang tidak valid'));
        }

        $pos->set("cart.{$this->product->product_id}.quantity", 1)
            ->call('confirmTransaction', 'free')
            ->call('processTransaction')
            ->assertDispatched('toast', fn ($e, $p) => str_contains($p['message'], 'Metode pembayaran tidak valid'));

        $this->assertSame(0, SalesTransaction::count());
        $this->assertSame(5, $this->currentStock());
    }

    public function test_voiding_a_cash_sale_restores_stock_and_shift_total_once(): void
    {
        $pos = $this->openShift(stock: 5);
        $pos->call('addToCart', $this->product->product_id)
            ->call('addToCart', $this->product->product_id)
            ->call('confirmTransaction', 'cash')
            ->call('processTransaction');
        $sale = SalesTransaction::firstOrFail();
        $this->assertSame(3, $this->currentStock());

        $history = Livewire::actingAs(User::where('nrp', '002')->firstOrFail())->test(\App\Livewire\Report\TransactionHistory::class);
        $history->call('voidTransaction', $sale->transaction_id)
            ->assertDispatched('toast', type: 'success', message: 'Transaksi dibatalkan. Stok dan saldo pelanggan (jika bayar via wallet) sudah dikembalikan.');
        $history->call('voidTransaction', $sale->transaction_id) // double click
            ->assertDispatched('toast', type: 'error', message: 'Transaksi ini sudah dibatalkan sebelumnya.');

        $this->assertSame('voided', $sale->fresh()->status);
        $this->assertSame(5, $this->currentStock(), 'Stock restored exactly once.');
        $this->assertEquals(0, $this->drawerSales(), 'Cancelled cash sale no longer counts in the shift.');

        // Closing the shift expects only the opening balance in the drawer.
        $pos->call('closeShift');
        $this->assertEquals(100000, \App\Models\CashDrawer::latest('drawer_id')->value('closing_balance'));
    }

    public function test_voiding_a_wallet_sale_refunds_the_customer_once(): void
    {
        $member = User::where('nrp', '101')->firstOrFail();
        $member->ensureMemberWallets();
        $member->getWallet('simpanan')->deposit(5000);
        $start = (int) $member->getWallet('simpanan')->fresh()->balance;

        $pos = $this->openShift(stock: 5);
        $pos->call('selectCustomer', $member->user_id)
            ->call('addToCart', $this->product->product_id)
            ->call('confirmTransaction', 'wallet')
            ->call('processTransaction');
        $sale = SalesTransaction::firstOrFail();
        $this->assertSame($start - 1000, (int) $member->getWallet('simpanan')->fresh()->balance);

        $history = Livewire::actingAs(User::where('nrp', '002')->firstOrFail())->test(\App\Livewire\PosKasirTransactionHistory::class);
        $history->call('voidTransaction', $sale->transaction_id)->call('voidTransaction', $sale->transaction_id);

        $this->assertSame($start, (int) $member->getWallet('simpanan')->fresh()->balance, 'Refunded exactly once.');
    }

    public function test_only_users_allowed_to_void_can_cancel_a_sale(): void
    {
        $pos = $this->openShift(stock: 5);
        $pos->call('addToCart', $this->product->product_id)->call('confirmTransaction', 'cash')->call('processTransaction');
        $sale = SalesTransaction::firstOrFail();

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        try {
            \App\Actions\VoidSale::handle($sale->transaction_id, User::where('nrp', '101')->firstOrFail());
        } finally {
            $this->assertSame('completed', $sale->fresh()->status);
        }
    }
}
