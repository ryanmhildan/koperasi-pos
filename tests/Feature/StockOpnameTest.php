<?php

namespace Tests\Feature;

use App\Livewire\StockOpnameCreate;
use App\Models\Location;
use App\Models\Price;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

/**
 * Stock counts set stock to what was physically counted, with a reason and a value for every difference.
 *
 * WARNING: this wipes the database configured for the test run. See README > Pengujian.
 */
class StockOpnameTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Location $location;
    private array $products;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') !== 'pgsql') {
            $this->markTestSkipped('Migrations require PostgreSQL.');
        }

        $this->seed();
        $this->admin = User::where('nrp', '001')->firstOrFail();
        $this->location = Location::firstOrFail();
        $this->products = Product::orderBy('product_id')->take(3)->get()->all();
        foreach ($this->products as $p) {
            Stock::updateOrCreate(['product_id' => $p->product_id, 'location_id' => $this->location->location_id], ['current_stock' => 10, 'last_updated' => now()]);
            Price::updateOrCreate(['product_id' => $p->product_id, 'location_id' => $this->location->location_id], ['average_price' => 2000]);
        }
    }

    private function stockOf(Product $p): int
    {
        return (int) Stock::where('product_id', $p->product_id)->where('location_id', $this->location->location_id)->value('current_stock');
    }

    public function test_count_sets_stock_and_records_differences_with_reason_and_value(): void
    {
        [$short, $extra, $same] = $this->products;

        $opname = StockOpname::record($this->location->location_id, [
            $short->product_id => ['counted' => 7, 'reason' => 'rusak', 'note' => 'Kemasan sobek'],
            $extra->product_id => ['counted' => 12, 'reason' => 'selisih_hitung'],
            $same->product_id => ['counted' => 10],
        ], $this->admin, 'Opname akhir bulan');

        $this->assertSame(7, $this->stockOf($short));
        $this->assertSame(12, $this->stockOf($extra));
        $this->assertSame(10, $this->stockOf($same));

        $items = $opname->items()->get()->keyBy('product_id');
        $this->assertSame(-3, $items[$short->product_id]->difference);
        $this->assertEquals(-6000, $items[$short->product_id]->value);
        $this->assertSame(2, $items[$extra->product_id]->difference);
        $this->assertSame(0, $items[$same->product_id]->difference);
        $this->assertEquals(-2000, $opname->items()->sum('value'));

        $out = StockMovement::where('reference_type', 'stock_opname')->where('product_id', $short->product_id)->firstOrFail();
        $this->assertSame('out', $out->movement_type);
        $this->assertSame(3, $out->quantity);
        $this->assertSame('Rusak: Kemasan sobek', $out->notes);
        $this->assertSame(2, StockMovement::where('reference_type', 'stock_opname')->count(), 'No movement for a line that matched.');

        $this->actingAs($this->admin)->get(route('pos.stock-movements'))->assertOk()
            ->assertSee('Stock opname #' . $opname->opname_id)->assertSee('Rusak: Kemasan sobek')->assertSee($this->admin->full_name);
    }

    public function test_a_difference_without_reason_saves_nothing(): void
    {
        [$a, $b] = $this->products;

        try {
            StockOpname::record($this->location->location_id, [
                $a->product_id => ['counted' => 9, 'reason' => 'hilang'],
                $b->product_id => ['counted' => 8],
            ], $this->admin);
            $this->fail('Expected the count to be rejected.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString($b->product_name, $e->getMessage());
        }

        $this->assertSame(0, StockOpname::count());
        $this->assertSame(10, $this->stockOf($a), 'All or nothing: the valid line is not applied either.');
    }

    public function test_sales_during_the_count_do_not_skew_it(): void
    {
        [$p] = $this->products;
        $page = Livewire::actingAs($this->admin)->test(StockOpnameCreate::class)
            ->set('locationId', (string) $this->location->location_id)
            ->set("counts.{$p->product_id}", '6')
            ->set("reasons.{$p->product_id}", 'hilang');

        // A sale happens after the page loaded but before saving: stock goes 10 -> 8.
        Stock::where('product_id', $p->product_id)->where('location_id', $this->location->location_id)->update(['current_stock' => 8]);

        $page->call('save')->assertRedirect();

        $item = StockOpname::firstOrFail()->items()->firstOrFail();
        $this->assertSame(8, $item->system_qty);
        $this->assertSame(-2, $item->difference, 'Difference against stock at the moment of saving.');
        $this->assertSame(6, $this->stockOf($p), 'The physical count wins.');
    }

    public function test_cashiers_cannot_count_stock(): void
    {
        $kasir = User::where('nrp', '002')->firstOrFail();

        $this->actingAs($kasir)->get(route('pos.stock-opname.index'))->assertForbidden();
        $this->actingAs($kasir)->get(route('pos.stock-opname.create'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('pos.stock-opname.create'))->assertOk()->assertSee($this->products[0]->product_name);
    }
}
