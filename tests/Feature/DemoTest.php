<?php

namespace Tests\Feature;

use App\Livewire\RoleFormModal;
use App\Livewire\UserFormModal;
use App\Livewire\UserManagement;
use App\Models\User;
use App\Support\Demo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Livewire\Volt\Volt;
use Tests\TestCase;

/**
 * Public demo mode: the demo seeder, one-click demo logins, and the limits that stop one
 * visitor from locking the shared accounts for everyone else.
 *
 * WARNING: this wipes the database configured for the test run. See README > Pengujian.
 */
class DemoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') !== 'pgsql') {
            $this->markTestSkipped('Migrations require PostgreSQL.');
        }

        $this->seed();
        config(['koperasi.demo' => true]);
    }

    private function demoUser(string $nrp): User
    {
        $user = User::factory()->create([
            'nrp' => $nrp,
            'username' => 'demo' . $nrp,
            'password' => Hash::make(Demo::PASSWORD),
        ]);
        $user->assignRole(Demo::ACCOUNTS[$nrp]['role']);

        return $user;
    }

    private function admin(): User
    {
        return User::where('nrp', '001')->firstOrFail();
    }

    public function test_visitor_can_sign_in_with_one_click(): void
    {
        $this->demoUser('9002');

        Volt::test('pages.auth.login')
            ->call('loginAsDemo', '9002')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticated();
        $this->assertSame('9002', auth()->user()->nrp);
    }

    public function test_one_click_sign_in_is_closed_when_demo_is_off_or_for_other_accounts(): void
    {
        $this->demoUser('9001');

        Volt::test('pages.auth.login')->call('loginAsDemo', '001')->assertNotFound();

        config(['koperasi.demo' => false]);
        Volt::test('pages.auth.login')->call('loginAsDemo', '9001')->assertNotFound();
        $this->assertGuest();

        $this->get('/login')->assertDontSee('Coba sebagai pengunjung');
    }

    public function test_login_page_lists_demo_accounts(): void
    {
        $this->get('/login')->assertOk()->assertSee('Coba sebagai pengunjung')->assertSee('9001')->assertSee(Demo::PASSWORD);
    }

    public function test_demo_account_cannot_change_its_password_profile_or_delete_itself(): void
    {
        $user = $this->demoUser('9003');
        $this->actingAs($user);

        Volt::test('profile.update-password-form')
            ->set('current_password', Demo::PASSWORD)
            ->set('password', 'locked-out-1')
            ->set('password_confirmation', 'locked-out-1')
            ->call('updatePassword')
            ->assertHasErrors('current_password');
        $this->assertTrue(Hash::check(Demo::PASSWORD, $user->fresh()->password));

        $email = $user->email;
        Volt::test('profile.update-profile-information-form')
            ->set('full_name', 'Diganti')
            ->set('email', 'diganti@example.com')
            ->call('updateProfileInformation');
        $this->assertSame($email, $user->fresh()->email);

        Volt::test('profile.delete-user-form')->set('password', Demo::PASSWORD)->call('deleteUser');
        $this->assertNotNull($user->fresh());
    }

    public function test_demo_account_can_change_its_password_when_demo_is_off(): void
    {
        $user = $this->demoUser('9003');
        config(['koperasi.demo' => false]);

        $this->actingAs($user);
        Volt::test('profile.update-password-form')
            ->set('current_password', Demo::PASSWORD)
            ->set('password', 'new-password-1')
            ->set('password_confirmation', 'new-password-1')
            ->call('updatePassword')
            ->assertHasNoErrors();
        $this->assertTrue(Hash::check('new-password-1', $user->fresh()->password));
    }

    public function test_demo_admin_cannot_edit_or_delete_users_or_change_roles_but_can_add_users(): void
    {
        $demoAdmin = $this->demoUser('9001');
        $kasir = User::where('nrp', '002')->firstOrFail();
        $kasirName = $kasir->full_name;

        Livewire::actingAs($demoAdmin)->test(UserFormModal::class)
            ->call('edit', $kasir->user_id)
            ->set('full_name', 'Diganti Pengunjung')
            ->call('save');
        $this->assertSame($kasirName, $kasir->fresh()->full_name);

        Livewire::actingAs($demoAdmin)->test(UserManagement::class)
            ->call('confirmUserDeletion', $kasir->user_id)
            ->call('deleteUser');
        $this->assertNotNull($kasir->fresh());

        $permissions = DB::table('role_has_permissions')->count();
        Livewire::actingAs($demoAdmin)->test(RoleFormModal::class)
            ->set('name', 'Role Pengunjung')
            ->call('store');
        $this->assertSame($permissions, DB::table('role_has_permissions')->count());
        $this->assertNull(DB::table('roles')->where('name', 'Role Pengunjung')->first());

        Livewire::actingAs($demoAdmin)->test(UserFormModal::class)
            ->call('create')
            ->set('nrp', '7777')
            ->set('username', 'pengunjung.baru')
            ->set('email', 'pengunjung@example.com')
            ->set('full_name', 'Pengunjung Baru')
            ->set('password', 'password-123')
            ->set('password_confirmation', 'password-123')
            ->set('join_date', now()->format('Y-m-d'))
            ->set('selectedRoles', ['Anggota'])
            ->call('save')
            ->assertHasNoErrors();
        $this->assertNotNull(User::where('nrp', '7777')->first());
    }

    public function test_admin_can_delete_a_new_member_that_has_empty_wallets(): void
    {
        $member = User::factory()->create(['nrp' => '7001', 'username' => 'baru.7001']);
        $member->assignRole('Anggota');
        $member->ensureMemberWallets();

        Livewire::actingAs($this->admin())->test(UserManagement::class)
            ->call('confirmUserDeletion', $member->user_id)
            ->call('deleteUser');

        $this->assertNull($member->fresh());
        $this->assertSame(0, DB::table('wallets')->where('holder_id', $member->user_id)->where('holder_type', User::class)->whereNull('deleted_at')->count());
    }
}
