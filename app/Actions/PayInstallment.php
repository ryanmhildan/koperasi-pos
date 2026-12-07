<?php

namespace App\Actions;

use App\Models\Angsuran;
use App\Models\Pinjaman;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * A member pays the next unpaid installment of their own active loan from their simpanan
 * wallet into the koperasi's cash. Used by the Angsuran Saya page and the demo seeder.
 */
class PayInstallment
{
    /** Whole rupiah due for an installment (wallet balances have no cents); rounded up so it never underpays. */
    public static function amountDue(Angsuran $installment): int
    {
        return (int) ceil(round((float) $installment->amount + (float) $installment->denda, 2));
    }

    /**
     * @return int the amount paid
     *
     * @throws RuntimeException with a message for the member
     */
    public static function handle(int $pinjamanId, User $member): int
    {
        return DB::transaction(function () use ($pinjamanId, $member) {
            // Loan and installment rows are locked so a double click cannot pay twice.
            $loan = Pinjaman::where('user_id', $member->user_id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->find($pinjamanId);
            if (!$loan) {
                throw new RuntimeException('Pinjaman tidak ditemukan atau sudah lunas.');
            }

            $installment = $loan->angsuran()->unpaid()->orderBy('due_date')->lockForUpdate()->first();
            if (!$installment) {
                throw new RuntimeException('Tidak ada angsuran yang perlu dibayar saat ini.');
            }

            $amount = self::amountDue($installment);
            $simpananWallet = $member->getWallet('simpanan');
            if (!$simpananWallet || $simpananWallet->balance < $amount) {
                throw new RuntimeException('Saldo di wallet simpanan tidak mencukupi.');
            }

            $koperasiUser = User::where('username', 'koperasi')->first();
            if (!$koperasiUser) {
                throw new RuntimeException('Akun koperasi belum disiapkan. Hubungi admin.');
            }
            $koperasiWallet = $koperasiUser->getWallet('utama')
                ?? $koperasiUser->createWallet(['name' => 'Utama', 'slug' => 'utama']);

            $simpananWallet->transfer($koperasiWallet, $amount, [
                'description' => 'Pembayaran Angsuran Pinjaman #' . $loan->pinjaman_id,
                'reference_id' => $installment->angsuran_id,
            ]);

            $installment->forceFill(['status' => 'paid', 'paid_date' => now(), 'payment_date' => now()])->save();
            $loan->recalculateRemainingBalance();

            return $amount;
        });
    }
}
