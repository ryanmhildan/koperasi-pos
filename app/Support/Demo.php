<?php

namespace App\Support;

use App\Models\User;

/**
 * Public demo mode (KOPERASI_DEMO=true): the login page lists ready-made accounts so anyone can
 * try the app. Visitors share those accounts, so while signed in as one of them they cannot
 * lock others out: no changing passwords, emails or roles, no deleting users, no editing role
 * permissions. Everything else (selling, approving, recording) works normally.
 */
class Demo
{
    public const PASSWORD = 'demo12345';

    /** NRP => what the account is for. Created by DemoSeeder. */
    public const ACCOUNTS = [
        '9001' => ['role' => 'Admin', 'name' => 'Admin Demo', 'hint' => 'Semua menu: stok, koperasi, laporan, pengguna'],
        '9002' => ['role' => 'Kasir', 'name' => 'Kasir Demo', 'hint' => 'Buka shift dan jualan di kasir (POS)'],
        '9003' => ['role' => 'Anggota', 'name' => 'Anggota Demo', 'hint' => 'Simpanan, pinjaman, angsuran milik sendiri'],
    ];

    public static function enabled(): bool
    {
        return (bool) config('koperasi.demo');
    }

    public static function isDemoAccount(?User $user): bool
    {
        return $user !== null && array_key_exists((string) $user->nrp, self::ACCOUNTS);
    }

    /** True when demo mode is on and the signed-in user is a shared demo account. */
    public static function restricted(): bool
    {
        return self::enabled() && self::isDemoAccount(auth()->user());
    }

    public const BLOCKED_MESSAGE = 'Tidak tersedia di akun demo: akun ini dipakai bersama pengunjung lain.';
}
