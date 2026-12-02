<?php

namespace Tests\Feature;

use App\Livewire\ApprovalConfirmationModal;
use App\Livewire\PosKasir;
use App\Models\Location;
use App\Models\Pinjaman;
use App\Models\Product;
use App\Models\SalesTransaction;
use App\Models\SalesTransactionDetail;
use App\Models\SellingPrice;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Receipts, the sales report and the overdue-installment list.
 *
 * WARNING: this wipes the database configured for the test run. See README > Pengujian.
 */
class SalesFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;
    private Location $location;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') !== 'pgsql') {
            $this->markTestSkipped('Migrations require PostgreSQL.');
        }

        $this->seed();
        $this->product = Product::firstOrFail();
        $this->location = Location::firstOrFail();
        SellingPrice::updateOrCreate(['product_id' => $this->product->product_id, 'location_id' => $this->location->location_id],
            ['selling_price' => 1000, 'average_price' => 600, 'discount' => 0]);
        \App\Models\Price::updateOrCreate(['product_id' => $this->product->product_id, 'location_id' => $this->location->location_id],
            ['average_price' => 600]);
        Stock::updateOrCreate(['product_id' => $this->product->product_id, 'location_id' => $this->location->location_id],
            ['current_stock' => 50, 'last_updated' => now()]);
    }

    private function user(string $nrp): User
    {
        return User::where('nrp', $nrp)->firstOrFail();
    }

    private function pos()
    {
        return Livewire::actingAs($this->user('002'))->test(PosKasir::class)
            ->set('location_id', $this->location->location_id)
            ->set('opening_balance', 100000)
            ->call('openShift');
    }

    // --- Receipts ---------------------------------------------------------------

    public function test_cash_sale_stores_amount_paid_and_change_and_prints_a_receipt(): void
    {
        $pos = $this->pos()
            ->call('addToCart', $this->product->product_id)
            ->call('addToCart', $this->product->product_id)
            ->set('cashReceived', 5000)
            ->call('confirmTransaction', 'cash')
            ->call('processTransaction');

        $sale = SalesTransaction::firstOrFail();
        $this->assertEquals(5000, $sale->amount_paid);
        $this->assertEquals(3000, $sale->change_amount);
        $pos->assertDispatched('receipt-ready', url: route('pos.receipt', $sale));

        $this->actingAs($this->user('002'))->get(route('pos.receipt', $sale))->assertOk()
            ->assertSee($sale->transaction_number)
            ->assertSeeInOrder(['TOTAL', '2.000', 'Tunai', '5.000', 'Kembali', '3.000']);
    }

    public function test_cash_less_than_the_total_is_rejected(): void
    {
        $this->pos()
            ->call('addToCart', $this->product->product_id)
            ->set('cashReceived', 500)
            ->call('confirmTransaction', 'cash')
            ->call('processTransaction')
            ->assertDispatched('toast', type: 'error', message: 'Uang pembeli kurang dari total belanja.');

        $this->assertSame(0, SalesTransaction::count());
    }

    public function test_members_cannot_open_receipts(): void
    {
        $this->pos()->call('addToCart', $this->product->product_id)->call('confirmTransaction', 'cash')->call('processTransaction');

        $this->actingAs($this->user('101'))->get(route('pos.receipt', SalesTransaction::firstOrFail()))->assertForbidden();
    }

    // --- Sales report -----------------------------------------------------------

    public function test_sales_report_counts_completed_sales_and_profit(): void
    {
        $pos = $this->pos();
        $pos->call('addToCart', $this->product->product_id)->call('addToCart', $this->product->product_id)
            ->call('confirmTransaction', 'cash')->call('processTransaction');        // 2 x 1000, cost 2 x 600
        $pos->call('addToCart', $this->product->product_id)->call('confirmTransaction', 'cash')->call('processTransaction');
        $voided = SalesTransaction::latest('transaction_id')->firstOrFail();
        \App\Actions\VoidSale::handle($voided->transaction_id, $this->user('001')); // must not count

        $summary = (new \App\Support\SalesReport(today(), today()))->summary();
        $this->assertSame(1, $summary['count']);
        $this->assertEquals(2000, $summary['revenue']);
        $this->assertEquals(1200, $summary['cost']);
        $this->assertEquals(800, $summary['profit']);

        $this->actingAs($this->user('001'))->get(route('report.sales'))->assertOk()
            ->assertSee('Rp 2.000')->assertSee('Rp 800')->assertSee($this->product->product_name);
    }

    public function test_csv_export_and_report_access(): void
    {
        $this->pos()->call('addToCart', $this->product->product_id)->call('confirmTransaction', 'cash')->call('processTransaction');

        $response = $this->actingAs($this->user('001'))
            ->get(route('report.sales.export', ['dari' => today()->toDateString(), 'sampai' => today()->toDateString()]));
        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF" . 'Tanggal;Jam;"No Transaksi"', $csv);
        $this->assertStringContainsString($this->product->product_code . ';', $csv);
        $this->assertStringContainsString(';1;1000;1000;600;400', $csv);

        // Cashiers see their own history, not the business report.
        $this->actingAs($this->user('002'))->get(route('report.sales'))->assertForbidden();
        $this->actingAs($this->user('002'))->get(route('report.sales.export', ['dari' => today()->toDateString(), 'sampai' => today()->toDateString()]))->assertForbidden();
    }

    // --- Overdue installments -----------------------------------------------------

    public function test_overdue_list_shows_late_and_due_soon_installments_with_whatsapp_reminder(): void
    {
        $member = $this->user('101');
        $member->update(['phone' => '0812-3456-7890']);
        $loan = Pinjaman::create(['user_id' => $member->user_id, 'loan_amount' => 300000, 'interest_rate' => 0, 'tenor_months' => 3,
            'loan_type' => 'regular', 'loan_purpose' => 'Test', 'loan_date' => today(), 'status' => 'pending', 'remaining_balance' => 300000]);
        Livewire::actingAs($this->user('001'))->test(ApprovalConfirmationModal::class)->call('openModal', $loan->pinjaman_id)->call('approve');

        [$first, $second] = $loan->angsuran()->orderBy('due_date')->take(2)->get()->all();
        $first->forceFill(['due_date' => today()->subDays(4)])->save();
        $second->forceFill(['due_date' => today()->addDays(3)])->save();

        $this->actingAs($this->user('001'))->get(route('koperasi.tunggakan'))->assertOk()
            ->assertSeeInOrder(['Terlambat', $member->full_name, '4 hari', 'Jatuh tempo 7 hari ke depan', $member->full_name])
            ->assertSee('https://wa.me/6281234567890?text=', false);

        $this->actingAs($member)->get(route('koperasi.tunggakan'))->assertForbidden();
        $this->actingAs($member)->get('/dashboard')->assertSee('Bayar sekarang agar tidak menumpuk');
    }
}
