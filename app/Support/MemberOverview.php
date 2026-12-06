<?php

namespace App\Support;

use App\Models\Angsuran;
use App\Models\CashOutTransaction;
use App\Models\Pinjaman;
use App\Models\SimpananDepositRequest;
use App\Models\User;

/**
 * A member's money at a glance, shared by the dashboard and the "Ringkasan Akun" page.
 */
class MemberOverview
{
    public static function for(User $user): array
    {
        $simpanan = $user->getWallet('simpanan');

        $nextInstallment = Angsuran::query()
            ->whereHas('pinjaman', fn ($q) => $q->where('user_id', $user->user_id)->where('status', 'active'))
            ->unpaid()
            ->orderBy('due_date')
            ->first();

        $pending = array_filter([
            'Setoran simpanan' => SimpananDepositRequest::where('user_id', $user->user_id)->where('status', 'pending')->count(),
            'Pencairan' => CashOutTransaction::where('user_id', $user->user_id)->where('status', 'pending')->count(),
            'Pinjaman' => Pinjaman::where('user_id', $user->user_id)->where('status', 'pending')->count(),
        ]);

        return [
            'savings' => (int) ($simpanan?->balance ?? 0),
            'loanRemaining' => (float) Pinjaman::where('user_id', $user->user_id)->where('status', 'active')->sum('remaining_balance'),
            'activeLoans' => Pinjaman::where('user_id', $user->user_id)->where('status', 'active')->count(),
            'next' => $nextInstallment ? [
                // Whole rupiah, rounded up: what the member is actually charged (see MyAngsuran).
                'amount' => (int) ceil(round((float) $nextInstallment->amount + (float) $nextInstallment->denda, 2)),
                'due' => $nextInstallment->due_date,
                'overdue' => $nextInstallment->due_date->lt(today()),
                // Due within a week: shown in amber as a reminder.
                'dueSoon' => $nextInstallment->due_date->between(today(), today()->addDays(7)),
            ] : null,
            'pending' => $pending,
            // This month's simpanan wajib: lunas / menunggu / kurang / belum.
            'wajib' => (array) (new SimpananWajibMonth(now()))->statusFor($user) + ['month' => now()],
            'recent' => $simpanan ? $simpanan->transactions()->latest()->limit(5)->get() : collect(),
        ];
    }
}
