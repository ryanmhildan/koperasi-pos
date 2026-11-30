<?php

namespace Tests\Feature;

use App\Livewire\GrnCreate;
use App\Models\GoodReceiptNote;
use App\Models\Location;
use App\Models\Product;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Kasir may receive goods (view + create GRN) but must not edit or delete a saved GRN.
 *
 * WARNING: this wipes the database configured for the test run. See README > Pengujian.
 */
class GrnAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') !== 'pgsql') {
            $this->markTestSkipped('Migrations require PostgreSQL.');
        }

        // Not `$seed = true`: RefreshDatabase seeds only on the run's first migrate:fresh,
        // which an earlier test class may already have done without seeding.
        $this->seed();
    }

    private function user(string $nrp): User
    {
        return User::where('nrp', $nrp)->firstOrFail();
    }

    public function test_kasir_can_view_and_create_grn_but_not_edit_or_delete(): void
    {
        $kasir = $this->user('002');

        $this->assertTrue($kasir->can('view grn'));
        $this->assertTrue($kasir->can('create grn'));
        $this->assertFalse($kasir->can('edit grn'));
        $this->assertFalse($kasir->can('delete grn'));

        $this->actingAs($kasir)->get('/pos/grn')->assertOk()->assertSee('Buat GRN Baru');
        $this->actingAs($kasir)->get('/pos/grn/create')->assertOk();
    }

    public function test_anggota_cannot_open_grn_pages(): void
    {
        $anggota = $this->user('101');

        $this->actingAs($anggota)->get('/pos/grn')->assertForbidden();
        $this->actingAs($anggota)->get('/pos/grn/create')->assertForbidden();
    }

    public function test_kasir_grn_records_creator_and_adds_stock(): void
    {
        $kasir = $this->user('002');
        $product = Product::firstOrFail();
        $location = Location::firstOrFail();
        $stockBefore = (int) Stock::where('product_id', $product->product_id)
            ->where('location_id', $location->location_id)->value('current_stock');

        Livewire::actingAs($kasir)->test(GrnCreate::class)
            ->set('location_id', $location->location_id)
            ->set('reference_number', 'SJ-TEST-001')
            ->call('addProduct', $product->product_id)
            ->set("items.{$product->product_id}.quantity", 4)
            ->set("items.{$product->product_id}.price", 2500)
            ->call('save')
            ->assertHasNoErrors();

        $grn = GoodReceiptNote::where('reference_number', 'SJ-TEST-001')->firstOrFail();
        $this->assertSame($kasir->user_id, $grn->created_by);
        $this->assertSame($stockBefore + 4, (int) Stock::where('product_id', $product->product_id)
            ->where('location_id', $location->location_id)->value('current_stock'));

        $this->actingAs($kasir)->get('/pos/grn')->assertSee($kasir->full_name);
    }

    public function test_save_validates_even_when_called_directly(): void
    {
        $product = Product::firstOrFail();

        Livewire::actingAs($this->user('002'))->test(GrnCreate::class)
            ->set('location_id', Location::firstOrFail()->location_id)
            ->set('reference_number', 'SJ-TEST-002')
            ->call('addProduct', $product->product_id)
            ->set("items.{$product->product_id}.quantity", -5)
            ->call('save')
            ->assertHasErrors("items.{$product->product_id}.quantity");

        $this->assertSame(0, GoodReceiptNote::count());
    }
}
