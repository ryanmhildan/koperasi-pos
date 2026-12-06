<?php

namespace App\Support;

use App\Models\Angsuran;
use App\Models\CashDrawer;
use App\Models\CashOutTransaction;
use App\Models\Pinjaman;
use App\Models\SalesTransaction;
use App\Models\SimpananDepositRequest;
use App\Models\Stock;
use App\Models\User;

/**
 * What each role should see first on the dashboard: work waiting for them and today's figures.
 * Every block is only built when the user may open the page it links to.
 */
class DashboardData
{
    /**
     * Counts of things waiting for a decision. Zero counts are kept, so the admin also
     * sees that nothing is pending.
     *
     * @return array<int, array{label: string, hint: string, count: int, route: string, icon: string}>
     */
    public static function actions(User $user): array
    {
        $items = [];

        if ($user->can('create simpanan')) {
            $items[] = ['label' => 'Setoran menunggu', 'hint' => 'Setujui setelah uang diterima', 'icon' => 'banknotes', 'route' => 'koperasi.simpanan',
                'count' => SimpananDepositRequest::where('status', 'pending')->count()];
        }
        if ($user->can('view simpanan')) {
            $items[] = ['label' => 'Wajib belum lunas', 'hint' => 'Simpanan wajib ' . now()->isoFormat('MMMM'), 'icon' => 'calendar', 'route' => 'koperasi.simpanan-wajib',
                'count' => (new SimpananWajibMonth(now()))->rows()->whereIn('status', [SimpananWajibMonth::BELUM, SimpananWajibMonth::KURANG])->count()];
        }
        if ($user->can('edit cashout')) {
            $items[] = ['label' => 'Pencairan menunggu', 'hint' => 'Penarikan tunai anggota', 'icon' => 'download', 'route' => 'koperasi.cashout',
                'count' => CashOutTransaction::where('status', 'pending')->count()];
        }
        if ($user->can('edit pinjaman')) {
            $items[] = ['label' => 'Pinjaman menunggu', 'hint' => 'Pengajuan pinjaman baru', 'icon' => 'card', 'route' => 'koperasi.pinjaman',
                'count' => Pinjaman::where('status', 'pending')->count()];
        }
        if ($user->can('view angsuran')) {
            $items[] = ['label' => 'Angsuran terlambat', 'hint' => 'Lewat jatuh tempo, belum dibayar', 'icon' => 'calendar', 'route' => 'koperasi.tunggakan',
                'count' => Angsuran::unpaid()->whereDate('due_date', '<', today())->count()];
        }
        if ($user->can('view stock')) {
            $items[] = ['label' => 'Stok menipis', 'hint' => 'Di bawah stok minimum produk', 'icon' => 'cube', 'route' => 'pos.stock',
                'count' => self::lowStockQuery()->count()];
        }

        return $items;
    }

    /** Active products at or below their minimum stock, per location. */
    public static function lowStockQuery()
    {
        return Stock::query()
            ->join('products', 'products.product_id', '=', 'stock.product_id')
            ->where('products.is_active', true)
            ->whereColumn('stock.current_stock', '<=', 'products.minimum_stock');
    }

    /**
     * Today's completed sales: all cashiers for those who may see reports, otherwise the user's own.
     *
     * @return array{count: int, total: float, scope: string}|null
     */
    public static function salesToday(User $user): ?array
    {
        if (!$user->can('access pos') && !$user->can('view reports')) {
            return null;
        }

        $query = SalesTransaction::whereDate('transaction_date', today())->where('status', 'completed');
        $all = $user->can('view reports');
        if (!$all) {
            $query->where('cashier_id', $user->user_id);
        }

        return ['count' => (clone $query)->count(), 'total' => (float) $query->sum('total_amount'), 'scope' => $all ? 'Semua kasir' : 'Penjualan Anda'];
    }

    /**
     * The cashier's open shift, if any.
     *
     * @return array{location: string, since: string, sales: float, count: int}|null|false  false = no open shift
     */
    public static function shift(User $user): array|false|null
    {
        if (!$user->can('access pos')) {
            return null;
        }

        $drawer = CashDrawer::with('location')->where('user_id', $user->user_id)->where('status', 'open')->latest('drawer_id')->first();
        if (!$drawer) {
            // Nudge cashiers to open a shift; admins only see the card while they have one open.
            return $user->can('view reports') ? null : false;
        }

        $sales = SalesTransaction::where('drawer_id', $drawer->drawer_id)->where('status', 'completed');

        return [
            'location' => $drawer->location->location_name ?? '-',
            // shift_start is a time column; take the date from shift_date.
            'since' => $drawer->shift_date->copy()->setTimeFromTimeString(substr((string) $drawer->shift_start, -8))->isoFormat('D MMM, HH:mm'),
            'sales' => (float) (clone $sales)->sum('total_amount'),
            'count' => $sales->count(),
        ];
    }
}
