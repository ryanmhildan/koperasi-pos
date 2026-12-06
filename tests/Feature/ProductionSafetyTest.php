<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Livewire\Volt\Volt;
use Tests\TestCase;

/**
 * Going live: inactive accounts cannot sign in, registration can be closed, production is not
 * seeded with demo accounts, and the admin/security commands work.
 *
 * WARNING: this wipes the database configured for the test run. See README > Pengujian.
 */
class ProductionSafetyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') !== 'pgsql') {
            $this->markTestSkipped('Migrations require PostgreSQL.');
        }
    }

    public function test_inactive_accounts_cannot_sign_in_and_are_signed_out_mid_session(): void
    {
        $this->seed();

        // The koperasi system account has a random password, but even with the right one it is refused.
        $koperasi = User::where('nrp', 'koperasi')->firstOrFail();
        $this->assertFalse($koperasi->is_active);
        $this->assertFalse(Hash::check('password', $koperasi->password));
        $koperasi->update(['password' => Hash::make('rahasia-diketahui')]);

        Volt::test('pages.auth.login')
            ->set('form.nrp', 'koperasi')->set('form.password', 'rahasia-diketahui')
            ->call('login')
            ->assertHasErrors('form.nrp');
        $this->assertGuest();

        // A member deactivated while signed in is signed out on the next request.
        $member = User::where('nrp', '101')->firstOrFail();
        $this->actingAs($member)->get('/dashboard')->assertOk();
        $member->update(['is_active' => false]);
        $this->actingAs($member->fresh())->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_registration_can_be_closed(): void
    {
        $this->seed();

        $this->get('/register')->assertOk();

        config(['koperasi.pendaftaran_terbuka' => false]);
        $this->get('/register')->assertNotFound();
    }

    public function test_production_seed_has_no_demo_accounts(): void
    {
        $this->app['env'] = 'production';
        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        $this->assertSame(0, User::whereIn('nrp', ['001', '002', '101'])->count());
        $this->assertSame(['koperasi'], User::pluck('nrp')->all(), 'Only the (inactive) koperasi account.');
        $this->assertNotNull(User::where('nrp', 'koperasi')->firstOrFail()->getWallet('utama'));
    }

    public function test_admin_command_creates_an_admin_and_rejects_weak_passwords(): void
    {
        $this->seed();

        $this->artisan('koperasi:admin', ['--nrp' => 'A01', '--nama' => 'Ketua Koperasi', '--email' => 'ketua@contoh.test'])
            ->expectsQuestion('Kata sandi (minimal 10 karakter)', 'password')
            ->expectsQuestion('Ulangi kata sandi', 'password')
            ->assertFailed();
        $this->assertNull(User::where('nrp', 'A01')->first());

        $this->artisan('koperasi:admin', ['--nrp' => 'A01', '--nama' => 'Ketua Koperasi', '--email' => 'ketua@contoh.test'])
            ->expectsQuestion('Kata sandi (minimal 10 karakter)', 'Sangat-Rahasia-2026')
            ->expectsQuestion('Ulangi kata sandi', 'Sangat-Rahasia-2026')
            ->assertSuccessful();

        $admin = User::where('nrp', 'A01')->firstOrFail();
        $this->assertTrue($admin->hasRole('Admin'));
        $this->assertTrue(Hash::check('Sangat-Rahasia-2026', $admin->password));

        // Existing NRP needs --perbarui.
        $this->artisan('koperasi:admin', ['--nrp' => '001'])->assertFailed();
    }

    public function test_security_check_lists_accounts_with_default_passwords(): void
    {
        $this->seed(); // demo accounts all use "password"

        $this->artisan('koperasi:cek-keamanan')
            ->expectsOutputToContain('akun aktif memakai kata sandi bawaan')
            ->assertFailed();

        User::where('nrp', '!=', 'koperasi')->get()->each(fn (User $u) => $u->update(['password' => Hash::make('Kuat-' . $u->nrp . '-2026!')]));

        $this->artisan('koperasi:cek-keamanan')
            ->expectsOutputToContain('Tidak ada akun aktif dengan kata sandi bawaan atau lemah.')
            ->assertSuccessful();
    }
}
