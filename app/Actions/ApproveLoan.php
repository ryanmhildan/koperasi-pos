<?php

namespace App\Actions;

use App\Models\Angsuran;
use App\Models\Pinjaman;
use App\Models\User;
use App\Support\Audit;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Approve a pending loan: disburse it into the member's simpanan wallet and create the
 * installment schedule, all or nothing. Used by the Pinjaman page and the demo seeder.
 */
class ApproveLoan
{
    /** @throws RuntimeException with a message for the admin */
    public static function handle(int $pinjamanId, User $admin): Pinjaman
    {
        return DB::transaction(function () use ($pinjamanId, $admin) {
            // The row lock stops a double click from disbursing the loan twice.
            $pinjaman = Pinjaman::whereKey($pinjamanId)->lockForUpdate()->first();
            if (!$pinjaman) {
                throw new RuntimeException('Pinjaman tidak ditemukan.');
            }
            if ($pinjaman->status !== 'pending') {
                throw new RuntimeException('Pinjaman ini tidak bisa disetujui.');
            }

            $pinjaman->status = 'active';
            $pinjaman->loan_date = now();
            $pinjaman->save();

            $user = $pinjaman->user;
            $user->ensureMemberWallets();
            $user->getWallet('simpanan')->deposit((int) round($pinjaman->loan_amount), [
                'description' => 'Pencairan Pinjaman: ' . $pinjaman->loan_purpose,
                'reference_id' => $pinjaman->pinjaman_id,
            ]);

            self::createSchedule($pinjaman);
            $pinjaman->recalculateRemainingBalance();
            Audit::log('pinjaman.disetujui', 'Menyetujui dan mencairkan pinjaman #' . $pinjaman->pinjaman_id . ' Rp ' . number_format((float) $pinjaman->loan_amount, 0, ',', '.') . ' untuk ' . $user->full_name, $pinjaman, null, $admin->user_id);

            return $pinjaman;
        });
    }

    public static function monthlyPayment(float $principal, float $interestRate, int $months): float
    {
        $rate = $interestRate / 100 / 12;
        if ($rate > 0) {
            return $principal * ($rate * pow(1 + $rate, $months)) / (pow(1 + $rate, $months) - 1);
        }

        return $principal / $months;
    }

    private static function createSchedule(Pinjaman $pinjaman): void
    {
        Angsuran::where('pinjaman_id', $pinjaman->pinjaman_id)->delete();
        $months = (int) $pinjaman->tenor_months;
        $monthlyPayment = self::monthlyPayment((float) $pinjaman->loan_amount, (float) $pinjaman->interest_rate, $months);

        // Whole rupiah, since wallet balances have no cents. The last installment takes
        // the rounding difference so the schedule adds up to the rounded total.
        $total = (int) round($monthlyPayment * $months);
        $regular = (int) round($monthlyPayment);

        $loanDate = Carbon::parse($pinjaman->loan_date);
        for ($i = 1; $i <= $months; $i++) {
            // Counted from the loan date each time, without overflow: a loan on 31 Jan is
            // due 28/29 Feb, then back to 31 Mar (not stuck on the 28th, not 3 Mar).
            Angsuran::create([
                'pinjaman_id' => $pinjaman->pinjaman_id,
                'amount' => $i < $months ? $regular : $total - $regular * ($months - 1),
                'due_date' => $loanDate->copy()->addMonthsNoOverflow($i)->format('Y-m-d'),
                'status' => 'pending',
            ]);
        }
    }
}
