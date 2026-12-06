<?php

namespace Tests\Feature;

use App\Livewire\MySimpanan;
use App\Livewire\ShuCalculator;
use App\Models\SalesTransaction;
use App\Models\SimpananDepositRequest;
use App\Models\User;
use App\Support\ShuCalculation;
use App\Support\Simpanan;
use App\Support\SimpananWajibMonth;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Monthly simpanan wajib tracking and the SHU calculator.
 *
 * WARNING: this wipes the database configured for the test run. See README > Pengujian.
 */
class SimpananWajibShuTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') !== 'pgsql') {
            $this->markTestSkipped('Migrations require PostgreSQL.');
        }

        $this->seed();
        $this->admin = User::where('nrp', '001')->firstOrFail();
        config(['koperasi.simpanan_wajib' => 50000]);
    }

    private function member(string $nrp): User
    {
        $user = User::where('nrp', $nrp)->firstOrFail();
        $user->ensureMemberWallets();

        return $user;
    }

    private function deposit(User $user, int $amount, string $kind, ?string $period = null): void
    {
        $user->getWallet('simpanan')->deposit($amount, Simpanan::meta($kind, $period ? Carbon::parse($period . '-01') : null, null));
    }

    // --- Simpanan wajib ---------------------------------------------------------------

    public function test_member_request_for_a_month_counts_once_approved(): void
    {
        $member = $this->member('101');
        $month = now()->format('Y-m');

        Livewire::actingAs($member)->test(MySimpanan::class)
            ->assertSet('kind', 'wajib')->assertSet('amount', 50000)->assertSet('period', $month)
            ->call('requestDeposit')->assertHasNoErrors();

        $request = SimpananDepositRequest::firstOrFail();
        $this->assertSame('wajib', $request->kind);
        $this->assertSame($month, $request->period->format('Y-m'));

        $wajib = new SimpananWajibMonth(now());
        $this->assertSame(SimpananWajibMonth::MENUNGGU, $wajib->statusFor($member)->status);

        SimpananDepositRequest::approve($request->deposit_request_id, $this->admin);
        $this->assertSame(SimpananWajibMonth::LUNAS, (new SimpananWajibMonth(now()))->statusFor($member)->status);

        $tx = $member->getWallet('simpanan')->transactions()->latest('id')->first();
        $this->assertSame('wajib', $tx->meta['kind']);
        $this->assertSame($month, $tx->meta['period']);
        // Paid for this month only: next month is still open.
        $this->assertSame(SimpananWajibMonth::BELUM, (new SimpananWajibMonth(now()->addMonthNoOverflow()))->statusFor($member)->status);
    }

    public function test_monthly_page_shows_paid_short_and_unpaid_members_with_reminders(): void
    {
        $paid = $this->member('101');
        $short = $this->member('102');
        $unpaid = $this->member('103');
        $unpaid->update(['phone' => '081234567890']);
        $month = now()->format('Y-m');

        $this->deposit($paid, 50000, 'wajib', $month);
        $this->deposit($short, 20000, 'wajib', $month);
        $this->deposit($short, 500000, 'sukarela');               // not wajib: does not count
        // An older deposit without kind/period still counts for the month it was made in.
        $this->member('104')->getWallet('simpanan')->deposit(50000, ['description' => 'Setoran simpanan: Simpanan wajib']);

        $rows = (new SimpananWajibMonth(now()))->rows()->keyBy(fn ($r) => $r->member->nrp);
        $this->assertSame('lunas', $rows['101']->status);
        $this->assertSame('kurang', $rows['102']->status);
        $this->assertSame(30000, $rows['102']->short);
        $this->assertSame('belum', $rows['103']->status);
        $this->assertSame('lunas', $rows['104']->status);

        $this->actingAs($this->admin)->get(route('koperasi.simpanan-wajib'))->assertOk()
            ->assertSee('2 dari 5')
            ->assertSee('https://wa.me/6281234567890?text=', false);

        $this->actingAs($paid)->get(route('koperasi.simpanan-wajib'))->assertForbidden();
        $this->actingAs($unpaid)->get('/dashboard')->assertSee('Kurang Rp 50.000');
    }

    // --- SHU --------------------------------------------------------------------------

    public function test_shu_is_split_by_savings_and_purchases(): void
    {
        $year = now()->year;
        $a = $this->member('101');
        $b = $this->member('102');

        // Savings basis: pokok + wajib only.
        $this->deposit($a, 100000, 'pokok');
        $this->deposit($a, 200000, 'wajib', now()->format('Y-m'));
        $this->deposit($b, 100000, 'pokok');
        $this->deposit($b, 900000, 'sukarela');                                       // not in the basis
        $b->getWallet('simpanan')->deposit(5000000, ['description' => 'Pencairan Pinjaman: Test']); // not savings

        // Purchases basis: completed sales linked to the member.
        $drawer = \App\Models\CashDrawer::create(['user_id' => $this->admin->user_id, 'location_id' => \App\Models\Location::firstOrFail()->location_id,
            'opening_balance' => 0, 'shift_date' => today(), 'shift_start' => now(), 'status' => 'open']);
        foreach ([[$a, 30000, 'completed'], [$b, 10000, 'completed'], [$b, 99000, 'voided']] as [$m, $amount, $status]) {
            SalesTransaction::create(['transaction_number' => 'T-' . uniqid(), 'user_id' => $m->user_id, 'cashier_id' => $this->admin->user_id, 'drawer_id' => $drawer->drawer_id,
                'transaction_date' => now()->toDateString(), 'transaction_time' => '10:00:00', 'sub_total' => $amount, 'discount' => 0,
                'total_amount' => $amount, 'payment_method' => 'wallet', 'status' => $status]);
        }

        $rows = (new ShuCalculation($year, 1000000, 20, 25))->rows()->keyBy(fn ($r) => $r->member->nrp);

        // Jasa modal pool 200.000 split 300.000 : 100.000; jasa usaha pool 250.000 split 30.000 : 10.000.
        $this->assertSame(300000, $rows['101']->savings);
        $this->assertSame(100000, $rows['102']->savings);
        $this->assertSame(150000, $rows['101']->modal);
        $this->assertSame(50000, $rows['102']->modal);
        $this->assertSame(187500, $rows['101']->usaha);
        $this->assertSame(62500, $rows['102']->usaha);
        $this->assertSame(337500, $rows['101']->total);
        $this->assertSame(0, $rows['103']->total);
    }

    public function test_shu_page_validates_percentages_and_access(): void
    {
        Livewire::actingAs($this->admin)->test(ShuCalculator::class)
            ->set('year', now()->year)
            ->set('totalShu', 1000000)
            ->set('modalPercent', 60)
            ->set('usahaPercent', 50)
            ->assertHasErrors('usahaPercent')
            ->set('usahaPercent', 25)
            ->assertHasNoErrors()
            ->assertSee('Pembagian per anggota');

        $this->actingAs($this->member('101'))->get(route('koperasi.shu'))->assertForbidden();
    }
}
