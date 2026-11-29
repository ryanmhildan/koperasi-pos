<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response
            ->assertOk()
            ->assertSeeVolt('pages.auth.register');
    }

    public function test_new_users_can_register_as_anggota(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $component = Volt::test('pages.auth.register')
            ->set('nrp', '9001')
            ->set('full_name', 'Test User')
            ->set('email', 'test@example.com')
            ->set('password', 'password')
            ->set('password_confirmation', 'password');

        $component->call('register');

        $component->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticated();

        $user = User::where('nrp', '9001')->firstOrFail();
        $this->assertSame('Test User', $user->full_name);
        $this->assertTrue($user->hasRole('Anggota'));
        $this->assertTrue($user->hasWallet('simpanan'));
        $this->assertTrue($user->hasWallet('pinjaman'));
    }

    public function test_nrp_and_email_must_be_unique(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $existing = User::factory()->create();

        Volt::test('pages.auth.register')
            ->set('nrp', $existing->nrp)
            ->set('full_name', 'Test User')
            ->set('email', $existing->email)
            ->set('password', 'password')
            ->set('password_confirmation', 'password')
            ->call('register')
            ->assertHasErrors(['nrp', 'email']);

        $this->assertGuest();
    }
}
