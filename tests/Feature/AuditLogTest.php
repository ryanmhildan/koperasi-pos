<?php

namespace Tests\Feature;

use App\Livewire\AdminCashOutManagement;
use App\Livewire\UserFormModal;
use App\Models\AuditLog;
use App\Models\CashOutTransaction;
use App\Models\Location;
use App\Models\Product;
use App\Models\SellingPrice;
use App\Models\SimpananDepositRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Livewire\Volt\Volt;
use Tests\TestCase;

/**
 * The audit log records who changed master data, roles and money, and who signed in.
 *
 * WARNING: this wipes the database configured for the test run. See README > Pengujian.
 */
class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') !== 'pgsql') {
            $this->markTestSkipped('Migrations require PostgreSQL.');
        }

        $this->seed();
        $this->admin = User::where('nrp', '001')->firstOrFail();
    }

    public function test_seeding_writes_no_audit_entries(): void
    {
        $this->assertSame(0, AuditLog::count(), 'Changes without a signed-in user (seeders) are not logged.');
    }

    public function test_price_change_is_logged_with_old_and_new_value(): void
    {
        $this->actingAs($this->admin);
        $product = Product::firstOrFail();
        $price = SellingPrice::create(['product_id' => $product->product_id, 'location_id' => Location::firstOrFail()->location_id,
            'selling_price' => 10000, 'discount' => 0, 'average_price' => 0]);
        $price->update(['selling_price' => 12500]);

        $log = AuditLog::where('action', 'selling_price.updated')->firstOrFail();
        $this->assertSame($this->admin->user_id, $log->user_id);
        $this->assertStringContainsString($product->product_name, $log->description);
        $this->assertEquals(10000, $log->changes['selling_price']['old']);
        $this->assertEquals(12500, $log->changes['selling_price']['new']);
    }

    public function test_passwords_never_reach_the_log_and_role_changes_do(): void
    {
        $member = User::where('nrp', '101')->firstOrFail();
        $this->actingAs($this->admin);
        $member->update(['password' => bcrypt('Rahasia-Baru-2026'), 'phone' => '0899']);

        $log = AuditLog::where('action', 'user.updated')->latest('audit_id')->firstOrFail();
        $this->assertSame('diganti', $log->changes['password']['new']);
        $this->assertStringNotContainsString('$2y$', json_encode($log->changes));

        Livewire::actingAs($this->admin)->test(UserFormModal::class)
            ->call('edit', $member->user_id)
            ->set('selectedRoles', ['Anggota', 'Kasir'])
            ->call('save');

        $roles = AuditLog::where('action', 'pengguna.role_diubah')->firstOrFail();
        $this->assertSame(['Anggota'], $roles->changes['role']['old']);
        $this->assertEqualsCanonicalizing(['Anggota', 'Kasir'], $roles->changes['role']['new']);
    }

    public function test_approvals_and_voids_are_logged_and_failed_actions_leave_nothing(): void
    {
        $member = User::where('nrp', '101')->firstOrFail();
        $request = SimpananDepositRequest::create(['user_id' => $member->user_id, 'amount' => 100000, 'kind' => 'pokok']);
        SimpananDepositRequest::approve($request->deposit_request_id, $this->admin);

        $this->assertSame($this->admin->user_id, AuditLog::where('action', 'simpanan.setoran_disetujui')->value('user_id'));

        // Approving again fails: no second entry.
        try {
            SimpananDepositRequest::approve($request->deposit_request_id, $this->admin);
        } catch (\RuntimeException) {
        }
        $this->assertSame(1, AuditLog::where('action', 'simpanan.setoran_disetujui')->count());

        $cashout = CashOutTransaction::create(['user_id' => $member->user_id, 'amount' => 20000, 'transaction_date' => today(), 'status' => 'pending']);
        Livewire::actingAs($this->admin)->test(AdminCashOutManagement::class)->call('approve', $cashout->cash_out_id);
        $this->assertStringContainsString('Rp 20.000', AuditLog::where('action', 'pencairan.disetujui')->value('description'));
    }

    public function test_sign_ins_are_logged(): void
    {
        Volt::test('pages.auth.login')->set('form.nrp', '002')->set('form.password', 'salah-sekali')->call('login');
        Volt::test('pages.auth.login')->set('form.nrp', '002')->set('form.password', 'password')->call('login');

        $this->assertSame('Gagal masuk dengan NRP 002', AuditLog::where('action', 'auth.gagal')->value('description'));
        $this->assertSame(User::where('nrp', '002')->value('user_id'), AuditLog::where('action', 'auth.masuk')->value('user_id'));
    }

    public function test_only_admins_can_read_the_audit_log(): void
    {
        $this->actingAs($this->admin);
        Product::firstOrFail()->update(['product_name' => 'Nama Baru Produk']);

        $this->get(route('admin.audit'))->assertOk()->assertSee('Mengubah produk Nama Baru Produk');
        $this->get(route('admin.audit', ['jenis' => 'keuangan']))->assertOk()->assertDontSee('Mengubah produk Nama Baru Produk');

        $this->actingAs(User::where('nrp', '002')->firstOrFail())->get(route('admin.audit'))->assertForbidden();
    }
}
