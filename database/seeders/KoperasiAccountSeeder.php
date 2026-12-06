<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * The koperasi's own account: it holds the main cash wallet ("utama") that installment
 * payments and the Dashboard Koperasi use. It is not a person and can never sign in:
 * inactive, with a random password nobody knows.
 */
class KoperasiAccountSeeder extends Seeder
{
    public function run(): void
    {
        $koperasi = User::firstOrCreate(
            ['nrp' => 'koperasi'],
            [
                'username' => 'koperasi',
                'email' => 'koperasi@koperasi.local',
                'password' => Hash::make(Str::random(40)),
                'full_name' => 'Koperasi',
                'join_date' => now()->toDateString(),
                'is_active' => false,
            ]
        );

        if (!$koperasi->hasWallet('utama')) {
            $koperasi->createWallet(['name' => 'Utama', 'slug' => 'utama']);
        }
    }
}
