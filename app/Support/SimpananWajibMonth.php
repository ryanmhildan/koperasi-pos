<?php

namespace App\Support;

use App\Models\SimpananDepositRequest;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Who has paid simpanan wajib for one month.
 *
 * A payment counts for the month in its meta.period. Older deposits without a period count
 * for the month they were made in (when their description says "wajib").
 */
class SimpananWajibMonth
{
    public const LUNAS = 'lunas';
    public const KURANG = 'kurang';
    public const MENUNGGU = 'menunggu';
    public const BELUM = 'belum';

    public readonly Carbon $month;
    public readonly int $target;

    public function __construct(Carbon $month, ?int $target = null)
    {
        $this->month = $month->copy()->startOfMonth();
        $this->target = $target ?? (int) config('koperasi.simpanan_wajib');
    }

    /** Amount paid per member (user_id => rupiah) for this month. */
    public function paid(): Collection
    {
        $period = $this->month->format('Y-m');

        return DB::table('transactions as t')
            ->join('wallets as w', 'w.id', '=', 't.wallet_id')
            ->where('w.slug', 'simpanan')
            ->where('w.holder_type', User::class)
            ->where('t.type', 'deposit')
            ->where('t.confirmed', true)
            ->where(function ($q) use ($period) {
                $q->whereRaw("t.meta->>'kind' = 'wajib' AND t.meta->>'period' = ?", [$period])
                  ->orWhere(function ($q) {
                      $q->whereRaw("t.meta->>'kind' IS NULL AND t.meta->>'description' ILIKE '%wajib%'")
                        ->whereBetween('t.created_at', [$this->month, $this->month->copy()->endOfMonth()]);
                  });
            })
            ->groupBy('w.holder_id')
            ->selectRaw('w.holder_id as user_id, sum(t.amount) as paid')
            ->pluck('paid', 'user_id')
            ->map(fn ($v) => (int) $v);
    }

    /** Pending (not yet approved) requests per member for this month. */
    public function pending(): Collection
    {
        return SimpananDepositRequest::where('status', 'pending')
            ->where('kind', 'wajib')
            ->whereDate('period', $this->month)
            ->groupBy('user_id')
            ->selectRaw('user_id, sum(amount) as amount')
            ->pluck('amount', 'user_id')
            ->map(fn ($v) => (int) round($v));
    }

    /**
     * One row per active member: paid, pending, shortfall and status.
     *
     * @return Collection<int, object{member: User, paid: int, pending: int, short: int, status: string}>
     */
    public function rows(): Collection
    {
        $paid = $this->paid();
        $pending = $this->pending();

        return User::role('Anggota')->where('is_active', true)->orderBy('full_name')->get()
            ->map(function (User $member) use ($paid, $pending) {
                $p = $paid[$member->user_id] ?? 0;
                $w = $pending[$member->user_id] ?? 0;

                return (object) [
                    'member' => $member,
                    'paid' => $p,
                    'pending' => $w,
                    'short' => max(0, $this->target - $p),
                    'status' => match (true) {
                        $p >= $this->target => self::LUNAS,
                        $w > 0 => self::MENUNGGU,
                        $p > 0 => self::KURANG,
                        default => self::BELUM,
                    },
                ];
            });
    }

    /** Status for one member (used on the member's own dashboard). */
    public function statusFor(User $member): object
    {
        $p = $this->paid()[$member->user_id] ?? 0;
        $w = $this->pending()[$member->user_id] ?? 0;

        return (object) [
            'paid' => $p,
            'short' => max(0, $this->target - $p),
            'status' => $p >= $this->target ? self::LUNAS : ($w > 0 ? self::MENUNGGU : ($p > 0 ? self::KURANG : self::BELUM)),
        ];
    }
}
