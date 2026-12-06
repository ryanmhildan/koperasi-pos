<?php

namespace App\Livewire;

use App\Support\ShuCalculation;
use Livewire\Component;

/**
 * For koperasi staff: work out each member's share of a year's SHU. Nothing is paid out;
 * the result can be exported and checked before the annual meeting (RAT).
 */
class ShuCalculator extends Component
{
    public $year;
    public $totalShu;
    public $modalPercent;
    public $usahaPercent;

    protected $validationAttributes = [
        'year' => 'tahun buku',
        'totalShu' => 'total SHU',
        'modalPercent' => 'persen jasa modal',
        'usahaPercent' => 'persen jasa usaha',
    ];

    public function mount(): void
    {
        // SHU is shared after the books close, so the last full year is the usual choice.
        $this->year = now()->year - 1;
        $this->modalPercent = config('koperasi.shu_jasa_modal_persen');
        $this->usahaPercent = config('koperasi.shu_jasa_usaha_persen');
    }

    protected function rules()
    {
        return [
            'year' => 'required|integer|min:2000|max:' . now()->year,
            'totalShu' => 'required|integer|min:0|max:100000000000',
            'modalPercent' => 'required|numeric|min:0|max:100',
            'usahaPercent' => 'required|numeric|min:0|max:100',
        ];
    }

    private function calculation(): ?ShuCalculation
    {
        $validator = validator($this->all(), $this->rules(), [], $this->validationAttributes);
        $validator->after(function ($v) {
            if ((float) $this->modalPercent + (float) $this->usahaPercent > 100) {
                $v->errors()->add('usahaPercent', 'Jasa modal + jasa usaha tidak boleh lebih dari 100%.');
            }
        });
        if ($validator->fails()) {
            $this->setErrorBag($validator->errors());
            return null;
        }
        $this->resetErrorBag();

        return new ShuCalculation((int) $this->year, (int) $this->totalShu, (float) $this->modalPercent, (float) $this->usahaPercent);
    }

    public function export()
    {
        $calc = $this->calculation();
        if (!$calc) {
            return null;
        }
        $rows = $calc->rows();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['NRP', 'Nama', 'Simpanan Pokok+Wajib', 'Belanja', 'Jasa Modal', 'Jasa Usaha', 'Total SHU'], ';');
            foreach ($rows as $r) {
                fputcsv($out, [$r->member->nrp, $r->member->full_name, $r->savings, $r->purchases, $r->modal, $r->usaha, $r->total], ';');
            }
            fclose($out);
        }, "shu_{$calc->year}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function render()
    {
        $calc = $this->totalShu !== null && $this->totalShu !== '' ? $this->calculation() : null;
        $rows = $calc?->rows() ?? collect();

        return view('livewire.shu-calculator', [
            'calc' => $calc,
            'rows' => $rows,
            'years' => range(now()->year, now()->year - 5),
        ])->layout('layouts.app');
    }
}
