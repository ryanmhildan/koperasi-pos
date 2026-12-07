<?php

namespace App\Console\Commands;

use App\Models\Location;
use App\Models\User;
use App\Support\Demo;
use Database\Seeders\CategorySeeder;
use Database\Seeders\DemoSeeder;
use Database\Seeders\KoperasiAccountSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Role;

/**
 * Fill the database with the public demo (see DemoSeeder): accounts, products, months of
 * activity. --fresh empties the whole database first, to reset a demo site.
 */
class SeedDemo extends Command
{
    protected $signature = 'koperasi:demo
        {--fresh : Hapus SEMUA data dulu (migrate:fresh), lalu isi ulang data demo}
        {--force : Jangan tanya konfirmasi}';

    protected $description = 'Isi database dengan data dan akun demo (untuk portofolio / uji coba)';

    public function handle(): int
    {
        if ($this->option('fresh')) {
            $this->warn('Semua data di database ' . config('database.connections.' . config('database.default') . '.host', '?') . ' akan DIHAPUS, termasuk akun Admin yang Anda buat sendiri.');
            if (!$this->option('force') && !$this->confirm('Lanjutkan?')) {
                return self::FAILURE;
            }
            $this->call('migrate:fresh', ['--force' => true]);
            foreach ([RolePermissionSeeder::class, LocationSeeder::class, CategorySeeder::class, UnitSeeder::class, KoperasiAccountSeeder::class] as $seeder) {
                $this->call('db:seed', ['--class' => $seeder, '--force' => true]);
            }
        } elseif (User::where('nrp', array_key_first(Demo::ACCOUNTS))->exists()) {
            $this->error('Data demo sudah ada. Untuk mengulang dari awal: php artisan koperasi:demo --fresh (menghapus semua data).');
            return self::FAILURE;
        } elseif (!Role::where('name', 'Admin')->exists() || !Location::where('location_name', 'Kantin Lantai 1')->exists()) {
            $this->error('Data dasar belum ada. Jalankan dulu: php artisan migrate --seed');
            return self::FAILURE;
        }

        $this->info('Mengisi data demo, bisa lama kalau database-nya jauh (lihat README: workflow Demo data lebih cepat)...');
        $started = microtime(true);
        // Not wrapped in one transaction: Bavix Wallet settles balances when each transaction
        // commits. If seeding stops halfway, start over with --fresh.
        if ($this->call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]) !== self::SUCCESS) {
            $this->error('Pengisian data demo gagal di tengah jalan (lihat error di atas). Ulangi dengan --fresh.');
            return self::FAILURE;
        }

        $this->newLine();
        $this->info(sprintf('Selesai dalam %d detik. Akun demo (kata sandi: %s):', microtime(true) - $started, Demo::PASSWORD));
        $this->table(['NRP', 'Peran', 'Untuk'], collect(Demo::ACCOUNTS)->map(fn ($a, $nrp) => [$nrp, $a['role'], $a['hint']])->values()->all());
        if (!Demo::enabled()) {
            $this->warn('Set KOPERASI_DEMO=true agar akun ini tampil di halaman login dan dilindungi dari perubahan kata sandi.');
        }

        return self::SUCCESS;
    }
}
