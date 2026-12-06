<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

/**
 * Create the first (or another) admin account, e.g. on a fresh production database where the
 * demo accounts are not seeded. The password is asked for without echoing it, so it does not
 * end up in shell history.
 */
class CreateAdmin extends Command
{
    protected $signature = 'koperasi:admin
                            {--nrp= : NRP untuk login}
                            {--nama= : Nama lengkap}
                            {--email= : Alamat email}
                            {--perbarui : Jika NRP sudah ada, jadikan Admin dan ganti kata sandinya}';

    protected $description = 'Buat atau perbarui akun Admin dengan kata sandi yang Anda tentukan';

    public function handle(): int
    {
        $nrp = $this->option('nrp') ?: $this->ask('NRP untuk login');
        $existing = User::where('nrp', $nrp)->first();

        if ($existing && !$this->option('perbarui')) {
            $this->error("NRP {$nrp} sudah dipakai ({$existing->full_name}). Jalankan ulang dengan --perbarui untuk menjadikannya Admin dan mengganti kata sandinya.");
            return self::FAILURE;
        }

        $name = $existing?->full_name ?? ($this->option('nama') ?: $this->ask('Nama lengkap'));
        $email = $existing?->email ?? ($this->option('email') ?: $this->ask('Email'));
        $password = $this->secret('Kata sandi (minimal 10 karakter)');
        $confirm = $this->secret('Ulangi kata sandi');

        $validator = Validator::make(
            ['nrp' => $nrp, 'full_name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirm],
            [
                'nrp' => 'required|string|max:50',
                'full_name' => 'required|string|max:255',
                'email' => ['required', 'email', $existing ? 'unique:users,email,' . $existing->user_id . ',user_id' : 'unique:users,email'],
                'password' => 'required|string|min:10|confirmed|not_in:password,password123,1234567890,admin12345',
            ],
            [], ['full_name' => 'nama lengkap', 'password' => 'kata sandi']
        );
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }
            return self::FAILURE;
        }

        $user = $existing ?? new User([
            'nrp' => $nrp,
            'username' => $nrp,
            'full_name' => $name,
            'email' => $email,
            'join_date' => now()->toDateString(),
        ]);
        $user->password = Hash::make($password);
        $user->is_active = true;
        $user->save();
        $user->syncRoles(['Admin']);
        \App\Support\Audit::log($existing ? 'pengguna.admin_diperbarui' : 'pengguna.admin_dibuat', ($existing ? 'Menjadikan Admin dan mengganti kata sandi ' : 'Membuat Admin ') . $user->full_name . ' (NRP ' . $user->nrp . ') lewat perintah koperasi:admin', $user, null, null);

        $this->info(($existing ? 'Akun diperbarui' : 'Akun dibuat') . ": {$user->full_name} (NRP {$user->nrp}) sekarang Admin.");

        return self::SUCCESS;
    }
}
