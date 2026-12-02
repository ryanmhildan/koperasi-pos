<?php

namespace App\Livewire;

use App\Models\Angsuran;
use Illuminate\Support\Str;
use Livewire\Component;

/**
 * For koperasi staff: unpaid installments that are late, and those due within the next week,
 * with a one-click WhatsApp reminder to the member.
 */
class OverdueInstallments extends Component
{
    public const DUE_SOON_DAYS = 7;

    /** wa.me link with a prefilled reminder, or null when the member has no usable phone number. */
    public static function whatsappLink(Angsuran $installment, int $amount): ?string
    {
        $user = $installment->pinjaman->user;
        $digits = preg_replace('/\D/', '', (string) $user->phone);
        if (strlen($digits) < 9) {
            return null;
        }
        // Indonesian numbers: 08xx -> 628xx
        $number = Str::startsWith($digits, '0') ? '62' . substr($digits, 1) : $digits;

        $late = $installment->due_date->lt(today());
        $text = "Halo {$user->full_name}, ini pengingat dari " . config('app.name') . '. '
            . "Angsuran pinjaman #{$installment->pinjaman_id} sebesar Rp " . number_format($amount, 0, ',', '.')
            . ($late ? ' sudah lewat jatuh tempo ' : ' jatuh tempo ')
            . $installment->due_date->isoFormat('D MMMM YYYY') . '. '
            . 'Pembayaran bisa dilakukan dari saldo simpanan di menu Angsuran Saya atau ke pengurus koperasi. Terima kasih.';

        return 'https://wa.me/' . $number . '?text=' . rawurlencode($text);
    }

    public function render()
    {
        $rows = Angsuran::with('pinjaman.user')
            ->unpaid()
            ->whereHas('pinjaman', fn ($q) => $q->where('status', 'active'))
            ->whereDate('due_date', '<=', today()->addDays(self::DUE_SOON_DAYS))
            ->orderBy('due_date')
            ->get()
            ->map(function (Angsuran $a) {
                $amount = (int) ceil(round((float) $a->amount + (float) $a->denda, 2));

                return (object) [
                    'installment' => $a,
                    'member' => $a->pinjaman->user,
                    'amount' => $amount,
                    'daysLate' => $a->due_date->lt(today()) ? (int) $a->due_date->diffInDays(today()) : 0,
                    'whatsapp' => self::whatsappLink($a, $amount),
                ];
            });

        return view('livewire.overdue-installments', [
            'late' => $rows->where('daysLate', '>', 0)->values(),
            'soon' => $rows->where('daysLate', 0)->values(),
        ])->layout('layouts.app');
    }
}
