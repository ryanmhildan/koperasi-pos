<?php

namespace App\Livewire\Report;

use App\Models\Location;
use App\Support\SalesReport;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;

class SalesReportPage extends Component
{
    #[Url(as: 'dari')]
    public string $from = '';
    #[Url(as: 'sampai')]
    public string $to = '';
    #[Url(as: 'lokasi')]
    public ?string $locationId = null;

    public function mount(): void
    {
        $this->from = $this->from ?: today()->startOfMonth()->toDateString();
        $this->to = $this->to ?: today()->toDateString();
    }

    /** Quick ranges: today, this week, this month, last month. */
    public function range(string $preset): void
    {
        [$from, $to] = match ($preset) {
            'today' => [today(), today()],
            'week' => [today()->startOfWeek(), today()],
            'last-month' => [today()->subMonthNoOverflow()->startOfMonth(), today()->subMonthNoOverflow()->endOfMonth()],
            default => [today()->startOfMonth(), today()],
        };
        $this->from = $from->toDateString();
        $this->to = $to->toDateString();
    }

    private function report(): SalesReport
    {
        // Browser-supplied dates: fall back to this month when invalid, and keep from <= to.
        try {
            $from = Carbon::parse($this->from)->startOfDay();
            $to = Carbon::parse($this->to)->startOfDay();
        } catch (\Throwable) {
            [$from, $to] = [today()->startOfMonth(), today()];
        }
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        return new SalesReport($from, $to, $this->locationId ? (int) $this->locationId : null);
    }

    public function render()
    {
        $report = $this->report();

        return view('livewire.report.sales-report', [
            'report' => $report,
            'summary' => $report->summary(),
            'days' => $report->byDay(),
            'products' => $report->topProducts(),
            'methods' => $report->byMethod(),
            'locations' => Location::where('is_active', true)->orderBy('location_name')->get(),
        ])->layout('layouts.app');
    }
}
