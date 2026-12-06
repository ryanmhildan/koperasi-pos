<?php

namespace App\Livewire;

use App\Support\SimpananWajibMonth;
use App\Support\WhatsApp;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * For koperasi staff: which members have paid this month's simpanan wajib,
 * with a WhatsApp reminder for those who have not.
 */
class SimpananWajib extends Component
{
    #[Url(as: 'bulan')]
    public string $month = '';

    #[Url(as: 'status')]
    public string $filter = '';

    public function mount(): void
    {
        $this->month = $this->month ?: now()->format('Y-m');
    }

    public function shiftMonth(int $by): void
    {
        $this->month = $this->monthDate()->addMonthsNoOverflow($by)->format('Y-m');
    }

    private function monthDate(): Carbon
    {
        // From the URL/browser: fall back to this month when it is not a valid "YYYY-MM".
        try {
            return Carbon::createFromFormat('Y-m', $this->month)->startOfMonth();
        } catch (\Throwable) {
            return now()->startOfMonth();
        }
    }

    public static function reminder(object $row, Carbon $month): ?string
    {
        $text = "Halo {$row->member->full_name}, ini pengingat dari " . config('app.name') . '. '
            . 'Simpanan wajib bulan ' . $month->isoFormat('MMMM YYYY') . ' sebesar Rp ' . number_format($row->short, 0, ',', '.')
            . ' belum kami terima. Setoran bisa diajukan di menu Simpanan Saya lalu diserahkan ke pengurus koperasi. Terima kasih.';

        return WhatsApp::link($row->member->phone, $text);
    }

    public function render()
    {
        $wajib = new SimpananWajibMonth($this->monthDate());
        $rows = $wajib->rows();

        return view('livewire.simpanan-wajib', [
            'monthDate' => $wajib->month,
            'target' => $wajib->target,
            'rows' => $this->filter ? $rows->where('status', $this->filter)->values() : $rows,
            'counts' => $rows->countBy('status'),
            'total' => $rows->count(),
            'collected' => $rows->sum(fn ($r) => min($r->paid, $wajib->target)),
        ])->layout('layouts.app');
    }
}
