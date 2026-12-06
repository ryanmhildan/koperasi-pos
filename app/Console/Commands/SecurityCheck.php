<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

/**
 * Before (and after) going live: active accounts that still use a default or weak password,
 * and settings that should not be on in production. Reads only; changes nothing.
 */
class SecurityCheck extends Command
{
    protected $signature = 'koperasi:cek-keamanan';

    protected $description = 'Cek akun dengan kata sandi bawaan/lemah dan pengaturan produksi yang berisiko';

    /** The seeders' demo password and other passwords too easy to guess. */
    private const WEAK = ['password', 'password123', '12345678', '123456789', '1234567890', 'koperasi', 'admin123', 'qwerty123'];

    public function handle(): int
    {
        $problems = 0;

        $weak = User::where('is_active', true)->get()->filter(function (User $user) {
            foreach (self::WEAK as $guess) {
                if (Hash::check($guess, $user->password)) {
                    return true;
                }
            }
            return false;
        });

        if ($weak->isNotEmpty()) {
            $problems += $weak->count();
            $this->error("{$weak->count()} akun aktif memakai kata sandi bawaan atau mudah ditebak:");
            $this->table(['NRP', 'Nama', 'Peran'], $weak->map(fn (User $u) => [$u->nrp, $u->full_name, $u->getRoleNames()->implode(', ') ?: '-'])->all());
            $this->line('Minta pemiliknya mengganti kata sandi, nonaktifkan akun demo (001, 002, 101-105) di menu Pengguna,');
            $this->line('atau untuk admin jalankan: php artisan koperasi:admin --nrp=<NRP> --perbarui');
        } else {
            $this->info('Tidak ada akun aktif dengan kata sandi bawaan atau lemah.');
        }

        if (app()->environment('production')) {
            if (config('app.debug')) {
                $problems++;
                $this->error('APP_DEBUG=true di produksi: halaman error menampilkan kode dan detail database. Set APP_DEBUG=false.');
            }
            if (config('koperasi.pendaftaran_terbuka')) {
                $this->warn('Pendaftaran /register terbuka untuk umum. Set KOPERASI_PENDAFTARAN_TERBUKA=false jika anggota didaftarkan oleh pengurus.');
            }
        } else {
            $this->line('APP_ENV=' . app()->environment() . ' (bukan production): pengecekan pengaturan produksi dilewati.');
        }

        return $problems > 0 ? self::FAILURE : self::SUCCESS;
    }
}
