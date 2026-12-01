<?php

namespace Tests\Feature;

use App\Livewire\ApprovalConfirmationModal;
use App\Livewire\GrnCreate;
use App\Models\Location;
use App\Models\Pinjaman;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Messages flashed during a Livewire action reach the user as a toast
 * (App\Livewire\Hooks\FlashMessagesAsToasts), and survive a redirect.
 *
 * WARNING: this wipes the database configured for the test run. See README > Pengujian.
 */
class FeedbackTest extends TestCase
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

    public function test_message_from_a_modal_is_shown_as_a_toast(): void
    {
        // Before: the approval modal flashed "berhasil disetujui" but nothing displayed it.
        $loan = Pinjaman::create([
            'user_id' => User::where('nrp', '101')->value('user_id'), 'loan_amount' => 500000, 'interest_rate' => 0,
            'tenor_months' => 2, 'loan_type' => 'regular', 'loan_purpose' => 'Test', 'loan_date' => today(),
            'status' => 'pending', 'remaining_balance' => 500000,
        ]);

        Livewire::actingAs(User::where('nrp', '001')->firstOrFail())->test(ApprovalConfirmationModal::class)
            ->call('openModal', $loan->pinjaman_id)
            ->call('approve')            ->assertDispatched('toast', type: 'success', message: 'Pinjaman berhasil disetujui.');

        $this->assertFalse(session()->has('message'), 'Shown once, as a toast, not again in a banner.');
    }

    public function test_message_before_a_redirect_is_kept_for_the_next_page(): void
    {
        $product = Product::firstOrFail();

        Livewire::actingAs(User::where('nrp', '002')->firstOrFail())->test(GrnCreate::class)
            ->set('location_id', Location::firstOrFail()->location_id)
            ->call('addProduct', $product->product_id)
            ->set("items.{$product->product_id}.price", 1000)
            ->call('save')
            ->assertRedirect(route('pos.grn.index'))
            ->assertNotDispatched('toast');

        $this->assertSame('GRN berhasil dibuat.', session('message'));
    }
}
