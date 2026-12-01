<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The sidebar, dashboard cards and page titles all come from App\Support\Navigation.
 * Each role sees only the pages it may open.
 *
 * WARNING: this wipes the database configured for the test run. See README > Pengujian.
 */
class NavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') !== 'pgsql') {
            $this->markTestSkipped('Migrations require PostgreSQL.');
        }

        $this->seed();
    }

    private function as(string $nrp)
    {
        return $this->actingAs(User::where('nrp', $nrp)->firstOrFail());
    }

    public function test_cashier_menu_shows_only_cashier_pages(): void
    {
        $this->as('002')->get('/dashboard')->assertOk()
            ->assertSee(route('pos.kasir'))
            ->assertSee(route('pos.grn.index'))
            ->assertDontSee(route('admin.users'))
            ->assertDontSee(route('koperasi.simpanan'))
            ->assertDontSee(route('me.simpanan'));
    }

    public function test_member_menu_shows_only_member_pages(): void
    {
        $this->as('101')->get('/dashboard')->assertOk()
            ->assertSee(route('me.simpanan'))
            ->assertSee(route('me.angsuran'))
            ->assertDontSee(route('pos.kasir'))
            ->assertDontSee(route('pos.stock'))
            ->assertDontSee(route('admin.users'));
    }

    public function test_page_title_breadcrumb_and_active_item_follow_the_route(): void
    {
        $this->as('002')->get('/pos/grn/create')->assertOk()
            ->assertSee('<title>Buat Penerimaan Barang · ' . config('app.name'), false)
            ->assertSeeInOrder(['Kasir &amp; Stok', 'Penerimaan Barang', 'Buat Penerimaan Barang'], false)
            ->assertSee('aria-current="page"', false);

        $this->as('101')->get('/profile')->assertOk()
            ->assertSee('<title>Profil · ' . config('app.name'), false);
    }
}
