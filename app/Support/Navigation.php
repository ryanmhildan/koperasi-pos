<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * The app's menu, in one place: the dashboard cards, the sidebar, page titles and
 * breadcrumbs are all built from it, so they cannot drift apart.
 */
class Navigation
{
    /** @return array<int, array{title: string, items: array<int, array<string, mixed>>}> */
    public static function sections(): array
    {
        return [
            ['title' => 'Kasir & Stok', 'items' => [
                ['label' => 'Kasir (POS)', 'description' => 'Mulai sesi penjualan.', 'route' => 'pos.kasir', 'permission' => 'access pos', 'icon' => 'cart', 'featured' => true],
                ['label' => 'Riwayat Transaksi', 'description' => 'Transaksi POS, detail, dan pembatalan.', 'route' => 'report.transactions', 'permission' => 'access pos', 'icon' => 'receipt'],
                ['label' => 'Stok', 'description' => 'Stok per lokasi.', 'route' => 'pos.stock', 'permission' => 'view stock', 'icon' => 'cube'],
                ['label' => 'Histori Stok', 'description' => 'Pergerakan stok masuk dan keluar.', 'route' => 'pos.stock-movements', 'permission' => 'view stock', 'icon' => 'arrows'],
                ['label' => 'Stock Opname', 'description' => 'Hitung stok fisik, catat barang rusak atau hilang.', 'route' => 'pos.stock-opname.index', 'permission' => 'edit stock', 'icon' => 'clipboard', 'children' => ['pos.stock-opname.create' => 'Hitung Stok']],
                ['label' => 'Produk', 'description' => 'Daftar produk.', 'route' => 'pos.products', 'permission' => 'view products', 'icon' => 'archive'],
                ['label' => 'Penerimaan Barang', 'description' => 'Catat barang masuk (GRN).', 'route' => 'pos.grn.index', 'permission' => 'view grn', 'icon' => 'truck', 'children' => ['pos.grn.create' => 'Buat Penerimaan Barang']],
            ]],
            ['title' => 'Koperasi', 'items' => [
                ['label' => 'Dashboard Koperasi', 'description' => 'Ringkasan keuangan koperasi.', 'route' => 'koperasi.dashboard', 'permission' => 'view koperasi dashboard', 'icon' => 'chart'],
                ['label' => 'Ringkasan Anggota', 'description' => 'Saldo dan pinjaman semua anggota.', 'route' => 'koperasi.financial-summary', 'permission' => 'view koperasi dashboard', 'icon' => 'clipboard'],
                ['label' => 'Simpanan', 'description' => 'Setoran dan persetujuannya.', 'route' => 'koperasi.simpanan', 'permission' => 'view simpanan', 'icon' => 'banknotes'],
                ['label' => 'Simpanan Wajib', 'description' => 'Siapa yang sudah dan belum bayar bulan ini.', 'route' => 'koperasi.simpanan-wajib', 'permission' => 'view simpanan', 'icon' => 'calendar'],
                ['label' => 'Pinjaman', 'description' => 'Pengajuan dan persetujuan pinjaman.', 'route' => 'koperasi.pinjaman', 'permission' => 'view pinjaman', 'icon' => 'card'],
                ['label' => 'Angsuran', 'description' => 'Jadwal dan pembayaran angsuran.', 'route' => 'koperasi.angsuran', 'permission' => 'view angsuran', 'icon' => 'calendar'],
                ['label' => 'Tunggakan', 'description' => 'Angsuran terlambat dan jatuh tempo minggu ini, kirim pengingat.', 'route' => 'koperasi.tunggakan', 'permission' => 'view angsuran', 'icon' => 'clock'],
                ['label' => 'Pencairan', 'description' => 'Setujui atau tolak penarikan tunai.', 'route' => 'koperasi.cashout', 'permission' => 'view cashout', 'icon' => 'download'],
                ['label' => 'SHU', 'description' => 'Hitung pembagian Sisa Hasil Usaha per anggota.', 'route' => 'koperasi.shu', 'permission' => 'view koperasi dashboard', 'icon' => 'chart'],
            ]],
            ['title' => 'Admin', 'items' => [
                ['label' => 'Pengguna', 'description' => 'Akun dan peran pengguna.', 'route' => 'admin.users', 'permission' => 'view users', 'icon' => 'users'],
                ['label' => 'Role & Izin', 'description' => 'Hak akses tiap peran.', 'route' => 'admin.roles', 'permission' => 'edit users', 'icon' => 'shield'],
                ['label' => 'Laporan Penjualan', 'description' => 'Omzet, laba kotor, produk terlaris, ekspor Excel.', 'route' => 'report.sales', 'permission' => 'view reports', 'icon' => 'chart'],
                ['label' => 'Histori Shift', 'description' => 'Riwayat shift kasir.', 'route' => 'report.shifts', 'permission' => 'view reports', 'icon' => 'clock'],
                ['label' => 'Harga Jual', 'description' => 'Harga dan diskon per lokasi.', 'route' => 'admin.pricing', 'permission' => 'edit products', 'icon' => 'tag'],
                ['label' => 'Lokasi', 'description' => 'Toko dan gudang.', 'route' => 'admin.locations', 'permission' => 'view locations', 'icon' => 'pin'],
                ['label' => 'Kategori', 'description' => 'Kategori produk.', 'route' => 'admin.categories', 'permission' => 'view categories', 'icon' => 'tags'],
                ['label' => 'Satuan', 'description' => 'Satuan produk.', 'route' => 'admin.units', 'permission' => 'view units', 'icon' => 'scale'],
                ['label' => 'Top Up Simpanan', 'description' => 'Tambah saldo simpanan anggota.', 'route' => 'admin.top-up-simpanan', 'permission' => 'edit users', 'icon' => 'plus'],
                ['label' => 'Jejak Audit', 'description' => 'Siapa mengubah apa dan kapan.', 'route' => 'admin.audit', 'permission' => 'edit users', 'icon' => 'shield'],
            ]],
            ['title' => 'Akun Saya', 'items' => [
                ['label' => 'Ringkasan Akun', 'description' => 'Saldo simpanan dan pinjaman.', 'route' => 'me.summary', 'permission' => 'isAnggota', 'icon' => 'user'],
                ['label' => 'Simpanan Saya', 'description' => 'Saldo dan pengajuan setoran.', 'route' => 'me.simpanan', 'permission' => 'isAnggota', 'icon' => 'banknotes'],
                ['label' => 'Pinjaman Saya', 'description' => 'Lihat dan ajukan pinjaman.', 'route' => 'me.pinjaman', 'permission' => 'isAnggota', 'icon' => 'card'],
                ['label' => 'Angsuran Saya', 'description' => 'Jadwal dan pembayaran angsuran.', 'route' => 'me.angsuran', 'permission' => 'isAnggota', 'icon' => 'calendar'],
                ['label' => 'Pencairan Saya', 'description' => 'Ajukan penarikan tunai.', 'route' => 'me.cashout', 'permission' => 'isAnggota', 'icon' => 'download'],
                ['label' => 'Riwayat Wallet', 'description' => 'Semua transaksi wallet.', 'route' => 'me.wallet-history', 'permission' => 'isAnggota', 'icon' => 'list'],
            ]],
        ];
    }

    /** Pages that are not in the menu but still need a title. */
    private const OTHER_PAGES = [
        'dashboard' => 'Dashboard',
        'profile' => 'Profil',
    ];

    /** Sections with only the items this user may open (empty sections dropped). */
    public static function for(?User $user): array
    {
        if (!$user) {
            return [];
        }

        return collect(self::sections())
            ->map(function ($section) use ($user) {
                $section['items'] = array_values(array_filter($section['items'],
                    fn ($item) => Route::has($item['route']) && $user->can($item['permission'])));

                return $section;
            })
            ->filter(fn ($section) => $section['items'] !== [])
            ->values()
            ->all();
    }

    /**
     * Title and breadcrumb trail for the current route, e.g.
     * ['title' => 'Buat Penerimaan Barang', 'trail' => [['Kasir & Stok', null], ['Penerimaan Barang', url], ...]].
     */
    public static function current(): array
    {
        $route = request()->route()?->getName();

        foreach (self::sections() as $section) {
            foreach ($section['items'] as $item) {
                if ($route === $item['route']) {
                    return ['title' => $item['label'], 'trail' => [[$section['title'], null], [$item['label'], null]]];
                }
                if (isset($item['children'][$route])) {
                    $title = $item['children'][$route];
                    return ['title' => $title, 'trail' => [[$section['title'], null], [$item['label'], route($item['route'])], [$title, null]]];
                }
            }
        }

        $title = self::OTHER_PAGES[$route] ?? null;

        return ['title' => $title, 'trail' => $title ? [[$title, null]] : []];
    }

    /** Whether a menu item is the current page (or one of its child pages). */
    public static function isActive(array $item): bool
    {
        return request()->routeIs($item['route'], ...array_keys($item['children'] ?? []));
    }
}
