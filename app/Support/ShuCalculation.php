<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Splits a year's SHU (Sisa Hasil Usaha) between members:
 * - jasa modal: SHU x jasa-modal % x (member's simpanan pokok + wajib / all members'), as of 31 December;
 * - jasa usaha: SHU x jasa-usaha % x (member's purchases / all members' purchases) in that year.
 * Shares are rounded down to whole rupiah; the leftover from rounding is reported, not paid.
 *
 * Purchases count only sales linked to a member: paid from their wallet, or with the member
 * selected at the cashier. Anonymous cash sales cannot be attributed to anyone.
 */
class ShuCalculation
{
    public readonly Carbon $yearEnd;

    public function __construct(
        public readonly int $year,
        public readonly int $totalShu,
        public readonly float $modalPercent,
        public readonly float $usahaPercent,
    ) {
        $this->yearEnd = Carbon::create($year, 12, 31)->endOfDay();
    }

    public function modalPool(): int
    {
        return (int) floor($this->totalShu * $this->modalPercent / 100);
    }

    public function usahaPool(): int
    {
        return (int) floor($this->totalShu * $this->usahaPercent / 100);
    }

    /** user_id => simpanan pokok + wajib deposited up to the end of the year. */
    private function savings(): Collection
    {
        [$kindSql, $bindings] = Simpanan::kindSql(['pokok', 'wajib']);

        return DB::table('transactions as t')
            ->join('wallets as w', 'w.id', '=', 't.wallet_id')
            ->where('w.slug', 'simpanan')
            ->where('w.holder_type', User::class)
            ->where('t.type', 'deposit')
            ->where('t.confirmed', true)
            ->where('t.created_at', '<=', $this->yearEnd)
            ->whereRaw($kindSql, $bindings)
            ->groupBy('w.holder_id')
            ->selectRaw('w.holder_id as user_id, sum(t.amount) as total')
            ->pluck('total', 'user_id')
            ->map(fn ($v) => (int) $v);
    }

    /** user_id => completed purchases in the year. */
    private function purchases(): Collection
    {
        return DB::table('sales_transactions')
            ->where('status', 'completed')
            ->whereNotNull('user_id')
            ->whereBetween('transaction_date', ["{$this->year}-01-01", "{$this->year}-12-31"])
            ->groupBy('user_id')
            ->selectRaw('user_id, sum(total_amount) as total')
            ->pluck('total', 'user_id')
            ->map(fn ($v) => (int) round($v));
    }

    /**
     * @return Collection<int, object{member: User, savings: int, purchases: int, modal: int, usaha: int, total: int}>
     */
    public function rows(): Collection
    {
        $savings = $this->savings();
        $purchases = $this->purchases();
        $savingsTotal = $savings->sum();
        $purchasesTotal = $purchases->sum();
        $modalPool = $this->modalPool();
        $usahaPool = $this->usahaPool();

        return User::role('Anggota')->orderBy('full_name')->get()
            ->map(function (User $member) use ($savings, $purchases, $savingsTotal, $purchasesTotal, $modalPool, $usahaPool) {
                $s = $savings[$member->user_id] ?? 0;
                $p = $purchases[$member->user_id] ?? 0;
                $modal = $savingsTotal > 0 ? (int) floor($modalPool * $s / $savingsTotal) : 0;
                $usaha = $purchasesTotal > 0 ? (int) floor($usahaPool * $p / $purchasesTotal) : 0;

                return (object) [
                    'member' => $member,
                    'savings' => $s,
                    'purchases' => $p,
                    'modal' => $modal,
                    'usaha' => $usaha,
                    'total' => $modal + $usaha,
                ];
            })
            ->sortByDesc('total')->values();
    }
}
