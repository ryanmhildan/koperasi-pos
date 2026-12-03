<?php

namespace Tests\Feature;

use App\Livewire\AdminCashOutManagement;
use App\Livewire\ApprovalConfirmationModal;
use App\Livewire\MarkAsPaidConfirmationModal;
use App\Livewire\MyAngsuran;
use App\Livewire\MyCashOut;
use App\Livewire\MySimpanan;
use App\Livewire\PayAngsuranConfirmationModal;
use App\Livewire\SimpananManagement;
use App\Models\Angsuran;
use App\Models\CashOutTransaction;
use App\Models\Pinjaman;
use App\Models\SimpananDepositRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Savings, loans, installments and cash-outs: money moves only through the intended,
 * server-checked paths, exactly once.
 *
 * WARNING: this wipes the database configured for the test run. See README > Pengujian.
 */
class FinanceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $member;
    private User $otherMember;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') !== 'pgsql') {
            $this->markTestSkipped('Migrations require PostgreSQL.');
        }

        $this->seed();
        $this->admin = User::where('nrp', '001')->firstOrFail();
        $this->member = User::where('nrp', '101')->firstOrFail();
        $this->otherMember = User::where('nrp', '102')->firstOrFail();
    }

    private function savings(User $user): int
    {
        return (int) $user->fresh()->getWallet('simpanan')->balance;
    }

    private function koperasiBalance(): int
    {
        return (int) User::where('username', 'koperasi')->firstOrFail()->getWallet('utama')->balance;
    }

    /** Admin approves a member's deposit request (the only way members get savings). */
    private function giveSavings(User $user, int $amount): void
    {
        $request = SimpananDepositRequest::create(['user_id' => $user->user_id, 'amount' => $amount]);
        SimpananDepositRequest::approve($request->deposit_request_id, $this->admin);
    }

    private function approvedLoan(User $user, int $amount = 1_200_000, float $rate = 12, int $months = 12): Pinjaman
    {
        $loan = Pinjaman::create([
            'user_id' => $user->user_id,
            'loan_amount' => $amount,
            'interest_rate' => $rate,
            'tenor_months' => $months,
            'loan_type' => 'regular',
            'loan_purpose' => 'Test',
            'loan_date' => today(),
            'status' => 'pending',
            'remaining_balance' => $amount,
        ]);

        Livewire::actingAs($this->admin)->test(ApprovalConfirmationModal::class)
            ->call('openModal', $loan->pinjaman_id)
            ->call('approve');

        return $loan->fresh();
    }

    // --- Savings deposits ---------------------------------------------------------

    public function test_member_deposit_is_only_a_request_until_admin_approves(): void
    {
        $before = $this->savings($this->member);

        Livewire::actingAs($this->member)->test(MySimpanan::class)
            ->set('amount', 50000)
            ->set('description', 'Setoran wajib')
            ->call('requestDeposit')
            ->assertHasNoErrors()
            ->assertSee('Menunggu');

        $this->assertSame($before, $this->savings($this->member), 'A request must not change the balance.');

        $request = SimpananDepositRequest::firstOrFail();
        Livewire::actingAs($this->admin)->test(SimpananManagement::class)
            ->call('approveDeposit', $request->deposit_request_id)
            ->call('approveDeposit', $request->deposit_request_id); // double click

        $this->assertSame($before + 50000, $this->savings($this->member), 'Approved once, credited once.');
        $this->assertSame('approved', $request->fresh()->status);
        $this->assertSame($this->admin->user_id, $request->fresh()->processed_by);
    }

    public function test_rejected_deposit_is_not_credited_and_members_cannot_approve(): void
    {
        $before = $this->savings($this->member);
        $request = SimpananDepositRequest::create(['user_id' => $this->member->user_id, 'amount' => 75000]);

        Livewire::actingAs($this->member)->test(MySimpanan::class); // page still works
        $this->actingAs($this->member)->get('/koperasi/simpanan')->assertForbidden();

        Livewire::actingAs($this->admin)->test(SimpananManagement::class)
            ->call('rejectDeposit', $request->deposit_request_id)
            ->call('approveDeposit', $request->deposit_request_id); // too late

        $this->assertSame('rejected', $request->fresh()->status);
        $this->assertSame($before, $this->savings($this->member));
    }

    public function test_deposit_request_needs_whole_rupiah_amount(): void
    {
        Livewire::actingAs($this->member)->test(MySimpanan::class)
            ->set('amount', '15000.50')
            ->call('requestDeposit')
            ->assertHasErrors('amount');

        $this->assertSame(0, SimpananDepositRequest::count());
    }

    // --- Loans and installments ---------------------------------------------------

    public function test_loan_approval_disburses_once_and_builds_a_whole_rupiah_schedule(): void
    {
        $before = $this->savings($this->member);
        $loan = $this->approvedLoan($this->member);

        // Approving again (double click) must not disburse twice.
        Livewire::actingAs($this->admin)->test(ApprovalConfirmationModal::class)
            ->call('openModal', $loan->pinjaman_id)
            ->call('approve');

        $this->assertSame('active', $loan->status);
        $this->assertSame($before + 1_200_000, $this->savings($this->member));

        $schedule = $loan->angsuran()->orderBy('due_date')->get();
        $this->assertCount(12, $schedule);
        foreach ($schedule as $installment) {
            $this->assertEquals(round($installment->amount), (float) $installment->amount, 'Installments are whole rupiah.');
        }
        $this->assertEquals($schedule->sum('amount'), (float) $loan->remaining_balance);
        $this->assertGreaterThan(1_200_000, $schedule->sum('amount'), 'Interest is included.');
    }

    public function test_due_dates_follow_the_loan_day_through_short_months(): void
    {
        $this->travelTo('2027-01-31 10:00:00');
        $loan = $this->approvedLoan($this->member, months: 4);

        $this->assertSame(
            ['2027-02-28', '2027-03-31', '2027-04-30', '2027-05-31'],
            $loan->angsuran()->orderBy('due_date')->pluck('due_date')->map(fn ($d) => $d->toDateString())->all()
        );
    }

    public function test_member_pays_the_real_installment_amount_not_what_the_browser_sends(): void
    {
        $loan = $this->approvedLoan($this->member);
        $first = $loan->angsuran()->orderBy('due_date')->firstOrFail();
        $savingsBefore = $this->savings($this->member);
        $koperasiBefore = $this->koperasiBalance();

        Livewire::actingAs($this->member)->test(MyAngsuran::class)
            ->set('pinjaman_id', $loan->pinjaman_id)
            ->assertSet('amount', (int) $first->amount)
            ->set('amount', 1) // tampered in the browser
            ->call('confirmPayAngsuran')
            ->assertDispatched('toast', fn ($e, $p) => str_contains($p['message'], 'berhasil'));

        $this->assertSame('paid', $first->fresh()->status);
        $this->assertNotNull($first->fresh()->paid_date);
        $this->assertSame($savingsBefore - (int) $first->amount, $this->savings($this->member));
        $this->assertSame($koperasiBefore + (int) $first->amount, $this->koperasiBalance());
        $this->assertSame(11, $loan->angsuran()->where('status', 'pending')->count(), 'Exactly one installment paid.');
    }

    public function test_late_installment_is_paid_first_and_reading_does_not_change_it(): void
    {
        $loan = $this->approvedLoan($this->member);
        $first = $loan->angsuran()->orderBy('due_date')->firstOrFail();
        $first->forceFill(['due_date' => today()->subDays(5)])->save();
        // Older code stored lateness as a status; such rows must still be payable.
        $second = $loan->angsuran()->orderBy('due_date')->skip(1)->firstOrFail();
        $second->forceFill(['status' => 'overdue', 'due_date' => today()->subDay()])->save();

        $this->assertSame('pending', $first->fresh()->status, 'Reading a late installment must not rewrite it.');
        $this->assertTrue($first->fresh()->is_overdue);

        Livewire::actingAs($this->member)->test(MyAngsuran::class)
            ->set('pinjaman_id', $loan->pinjaman_id)
            ->call('confirmPayAngsuran')
            ->call('confirmPayAngsuran');

        $this->assertSame('paid', $first->fresh()->status, 'The oldest late installment is paid first.');
        $this->assertSame('paid', $second->fresh()->status, "An installment stored as 'overdue' can be paid.");
        $this->assertSame(10, $loan->angsuran()->unpaid()->count());
    }

    public function test_member_cannot_see_or_pay_someone_elses_loan(): void
    {
        $loan = $this->approvedLoan($this->otherMember);
        $this->giveSavings($this->member, 500_000);
        $savingsBefore = $this->savings($this->member);

        Livewire::actingAs($this->member)->test(MyAngsuran::class)
            ->set('pinjaman_id', $loan->pinjaman_id)
            ->assertSet('pinjaman', null)
            ->assertSet('pinjaman_id', null)
            ->set('pinjaman_id', $loan->pinjaman_id) // and call the payment directly
            ->call('confirmPayAngsuran')
            ->assertDispatched('toast', fn ($e, $p) => str_contains($p['message'], 'tidak ditemukan'));

        Livewire::actingAs($this->member)->test(PayAngsuranConfirmationModal::class)
            ->call('openModal', $loan->pinjaman_id, 1)
            ->assertSet('pinjaman', null)
            ->assertDontSee($this->otherMember->full_name);

        $this->assertSame(12, $loan->angsuran()->where('status', 'pending')->count());
        $this->assertSame($savingsBefore, $this->savings($this->member));
    }

    public function test_insufficient_savings_pays_nothing(): void
    {
        $loan = $this->approvedLoan($this->member);
        // Spend the disbursed loan so the balance is too low.
        $this->member->getWallet('simpanan')->withdraw($this->savings($this->member) - 10);

        Livewire::actingAs($this->member)->test(MyAngsuran::class)
            ->set('pinjaman_id', $loan->pinjaman_id)
            ->call('confirmPayAngsuran')
            ->assertDispatched('toast', fn ($e, $p) => str_contains($p['message'], 'tidak mencukupi'));

        $this->assertSame(12, $loan->angsuran()->where('status', 'pending')->count());
        $this->assertSame(10, $this->savings($this->member));
    }

    public function test_paying_every_installment_closes_the_loan(): void
    {
        $before = $this->savings($this->member);
        $loan = $this->approvedLoan($this->member, amount: 300_000, rate: 0, months: 3);

        $page = Livewire::actingAs($this->member)->test(MyAngsuran::class)->set('pinjaman_id', $loan->pinjaman_id);
        $page->call('confirmPayAngsuran')->call('confirmPayAngsuran')->call('confirmPayAngsuran');

        $loan->refresh();
        $this->assertSame('closed', $loan->status);
        $this->assertEquals(0, (float) $loan->remaining_balance);
        // 0% interest: received 300.000, paid back 3 x 100.000.
        $this->assertSame($before, $this->savings($this->member));
        $page->call('confirmPayAngsuran')->assertDispatched('toast', fn ($e, $p) => str_contains($p['message'], 'tidak ditemukan atau sudah lunas'));
    }

    public function test_admin_mark_as_paid_sets_the_date_the_member_sees_and_only_once(): void
    {
        $loan = $this->approvedLoan($this->member);
        $first = $loan->angsuran()->orderBy('due_date')->firstOrFail();

        $modal = Livewire::actingAs($this->admin)->test(MarkAsPaidConfirmationModal::class);
        $modal->call('openModal', $first->angsuran_id)->call('markAsPaid');
        $modal->call('openModal', $first->angsuran_id)->call('markAsPaid');

        $this->assertNotNull($first->fresh()->paid_date);
        $this->assertEquals(
            $loan->angsuran()->where('status', 'pending')->sum('amount'),
            (float) $loan->fresh()->remaining_balance
        );
    }

    // --- Cash-outs ----------------------------------------------------------------

    public function test_cash_out_request_is_limited_to_the_balance(): void
    {
        $this->giveSavings($this->member, 100_000);

        Livewire::actingAs($this->member)->test(MyCashOut::class)
            ->set('amount', $this->savings($this->member) + 1)
            ->call('requestCashOut');

        $this->assertSame(0, CashOutTransaction::count());
    }

    public function test_cash_out_approval_withdraws_exactly_once(): void
    {
        $this->giveSavings($this->member, 100_000);
        $before = $this->savings($this->member);

        Livewire::actingAs($this->member)->test(MyCashOut::class)
            ->set('amount', 40_000)
            ->call('requestCashOut')
            ->assertHasNoErrors();
        $request = CashOutTransaction::firstOrFail();

        Livewire::actingAs($this->admin)->test(AdminCashOutManagement::class)
            ->call('approve', $request->cash_out_id)
            ->call('approve', $request->cash_out_id);

        $this->assertSame('approved', $request->fresh()->status);
        $this->assertSame($before - 40_000, $this->savings($this->member));
    }

    public function test_cash_out_is_rejected_when_balance_dropped_before_approval(): void
    {
        $this->giveSavings($this->member, 50_000);
        $request = CashOutTransaction::create([
            'user_id' => $this->member->user_id,
            'amount' => $this->savings($this->member) + 1,
            'transaction_date' => today(),
            'status' => 'pending',
        ]);
        $before = $this->savings($this->member);

        Livewire::actingAs($this->admin)->test(AdminCashOutManagement::class)
            ->call('approve', $request->cash_out_id);

        $this->assertSame('rejected', $request->fresh()->status);
        $this->assertSame($before, $this->savings($this->member));
    }

    public function test_members_cannot_approve_cash_outs(): void
    {
        $this->giveSavings($this->member, 50_000);
        $request = CashOutTransaction::create([
            'user_id' => $this->member->user_id,
            'amount' => 20_000,
            'transaction_date' => today(),
            'status' => 'pending',
        ]);

        Livewire::actingAs($this->member)->test(AdminCashOutManagement::class)
            ->call('approve', $request->cash_out_id)
            ->assertForbidden();

        $this->assertSame('pending', $request->fresh()->status);
    }

    // --- Koperasi cash (Dashboard Koperasi) ---------------------------------------

    public function test_koperasi_cash_deposit_and_withdraw_are_checked_and_cannot_overdraw(): void
    {
        $before = $this->koperasiBalance();

        Livewire::actingAs($this->admin)->test(\App\Livewire\KoperasiDashboard::class)
            ->set('depositAmount', 100000)->set('depositDescription', 'Modal awal')
            ->call('executeDeposit')
            ->assertDispatched('toast', type: 'success', message: 'Setoran ke kas koperasi tercatat.')
            ->set('withdrawAmount', $before + 100000 + 1)->set('withdrawDescription', 'Terlalu besar')
            ->call('executeWithdraw')
            ->assertDispatched('toast', type: 'error', message: 'Saldo kas koperasi tidak mencukupi.')
            ->set('withdrawAmount', '2500.5')->set('withdrawDescription', 'Pecahan')
            ->call('executeWithdraw')
            ->assertHasErrors('withdrawAmount');

        $this->assertSame($before + 100000, $this->koperasiBalance());

        // Members cannot move koperasi cash, even by calling the method directly.
        Livewire::actingAs($this->member)->test(\App\Livewire\KoperasiDashboard::class)
            ->set('depositAmount', 5000)->set('depositDescription', 'x')
            ->call('executeDeposit')
            ->assertForbidden();
        $this->assertSame($before + 100000, $this->koperasiBalance());
    }
}
