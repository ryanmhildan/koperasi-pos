<?php

namespace Tests\Feature;

use App\Livewire\ApprovalConfirmationModal;
use App\Livewire\DeleteConfirmationModal;
use App\Livewire\MarkAsPaidConfirmationModal;
use App\Livewire\PinjamanFormModal;
use App\Livewire\RoleFormModal;
use App\Livewire\SimpananFormModal;
use App\Livewire\UserFormModal;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The admin modals live in the app layout, so every signed-in page carries them.
 * Members and cashiers must not be able to use them, even by calling them from the browser.
 *
 * WARNING: this wipes the database configured for the test run. See README > Pengujian.
 */
class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') !== 'pgsql') {
            $this->markTestSkipped('Migrations require PostgreSQL.');
        }

        $this->seed();
    }

    private function user(string $nrp): User
    {
        return User::where('nrp', $nrp)->firstOrFail();
    }

    public static function adminModals(): array
    {
        return [
            [RoleFormModal::class],
            [UserFormModal::class],
            [SimpananFormModal::class],
            [PinjamanFormModal::class],
            [ApprovalConfirmationModal::class],
            [DeleteConfirmationModal::class],
            [MarkAsPaidConfirmationModal::class],
        ];
    }

    /** @dataProvider adminModals */
    public function test_member_and_cashier_cannot_use_admin_modals(string $modal): void
    {
        Livewire::actingAs($this->user('101'))->test($modal)->assertForbidden();
        Livewire::actingAs($this->user('002'))->test($modal)->assertForbidden();
    }

    public function test_pages_do_not_load_admin_modals_for_member_or_cashier(): void
    {
        $this->actingAs($this->user('101'))->get('/dashboard')
            ->assertOk()->assertDontSee('user-form-modal')->assertDontSee('pinjaman-form-modal');
        $this->actingAs($this->user('002'))->get('/pos/products')
            ->assertOk()->assertDontSee('user-form-modal')->assertDontSee('wire:click="create"', false)->assertDontSee('confirmProductDeletion');
    }

    public function test_admin_can_still_create_a_user_from_the_modal(): void
    {
        Livewire::actingAs($this->user('001'))->test(UserFormModal::class)
            ->set('nrp', '9100')
            ->set('username', '9100')
            ->set('email', 'baru@example.test')
            ->set('full_name', 'Anggota Baru')
            ->set('join_date', today()->toDateString())
            ->set('password', 'rahasia123')
            ->set('password_confirmation', 'rahasia123')
            ->set('selectedRoles', ['Anggota'])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue(User::where('nrp', '9100')->firstOrFail()->hasRole('Anggota'));
    }

    public function test_admin_modal_save_validates_when_called_directly(): void
    {
        Livewire::actingAs($this->user('001'))->test(UserFormModal::class)
            ->set('nrp', '101') // already taken
            ->set('selectedRoles', ['Admin'])
            ->call('save')
            ->assertHasErrors(['nrp', 'full_name']);
    }

    public function test_search_ignores_letter_case(): void
    {
        $product = Product::firstOrFail();

        $this->actingAs($this->user('002'));
        Livewire::test(\App\Livewire\GrnCreate::class)
            ->set('product_search', strtolower($product->product_code))
            ->assertSee($product->product_code);
    }

    public function test_transaction_history_search_works(): void
    {
        Livewire::actingAs($this->user('002'))->test(\App\Livewire\Report\TransactionHistory::class)
            ->set('search', 'kasir')
            ->assertOk();
    }
}
