<?php

namespace Tests\Feature;

use App\Models\CashDrawer;
use App\Models\CashOutTransaction;
use App\Models\Location;
use App\Models\SimpananDepositRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Each role's dashboard shows its own work first, and nothing from other roles.
 *
 * WARNING: this wipes the database configured for the test run. See README > Pengujian.
 */
class DashboardTest extends TestCase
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

    private function user(string $nrp): User
    {
        return User::where('nrp', $nrp)->firstOrFail();
    }

    public function test_admin_sees_pending_work_counts(): void
    {
        $member = $this->user('101');
        SimpananDepositRequest::create(['user_id' => $member->user_id, 'amount' => 50000]);
        SimpananDepositRequest::create(['user_id' => $member->user_id, 'amount' => 75000]);
        CashOutTransaction::create(['user_id' => $member->user_id, 'amount' => 20000, 'transaction_date' => today(), 'status' => 'pending']);

        $this->actingAs($this->user('001'))->get('/dashboard')->assertOk()
            ->assertSee('Perlu tindakan')
            ->assertSeeInOrder(['2', 'Setoran menunggu', '1', 'Pencairan menunggu'])
            ->assertSee('Penjualan hari ini')
            ->assertDontSee('Belum ada shift terbuka');
    }

    public function test_cashier_sees_shift_status_but_no_finance_work(): void
    {
        $kasir = $this->user('002');

        $this->actingAs($kasir)->get('/dashboard')->assertOk()
            ->assertSee('Belum ada shift terbuka')
            ->assertDontSee('Setoran menunggu')
            ->assertDontSee('Pinjaman menunggu');

        CashDrawer::create(['user_id' => $kasir->user_id, 'location_id' => Location::firstOrFail()->location_id,
            'opening_balance' => 100000, 'shift_date' => today(), 'shift_start' => now(), 'status' => 'open']);

        $this->actingAs($kasir)->get('/dashboard')->assertOk()
            ->assertSee('Shift aktif')
            ->assertSee('Penjualan Anda');
    }

    public function test_member_sees_own_money_and_requests(): void
    {
        $member = $this->user('101');
        SimpananDepositRequest::create(['user_id' => $member->user_id, 'amount' => 50000]);

        $this->actingAs($member)->get('/dashboard')->assertOk()
            ->assertSee('Saldo simpanan')
            ->assertSee('Angsuran berikutnya')
            ->assertSee('1 menunggu')
            ->assertDontSee('Perlu tindakan')
            ->assertDontSee('Penjualan hari ini');

        $this->actingAs($member)->get('/me/summary')->assertOk()->assertSee('Saldo simpanan');
    }
}
