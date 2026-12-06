<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Roles, master data and the koperasi account are needed everywhere.
     * Demo users (password "password") and fake products only outside production:
     * in production, create the first admin with `php artisan koperasi:admin`.
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            LocationSeeder::class,
            CategorySeeder::class,
            UnitSeeder::class,
            KoperasiAccountSeeder::class,
        ]);

        if (app()->environment('production')) {
            $this->command?->warn('Produksi: akun dan produk demo tidak dibuat. Buat admin dengan: php artisan koperasi:admin');
            return;
        }

        $this->call([
            UserSeeder::class,
            ProductSeeder::class,
        ]);
    }
}
