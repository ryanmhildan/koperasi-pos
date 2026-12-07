<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Demo;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * php artisan koperasi:demo on a database that already has the base data and an admin.
 * Migrates and commits for real instead of using RefreshDatabase's wrapping transaction: Bavix Wallet settles
 * balances when each transaction commits, so the seeder cannot run inside an open one.
 *
 * WARNING: this wipes the database configured for the test run. See README > Pengujian.
 */
class DemoSeederTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') !== 'pgsql') {
            $this->markTestSkipped('Migrations require PostgreSQL.');
        }

        $this->artisan('migrate:fresh');
        $this->seed();
    }

    protected function tearDown(): void
    {
        // The seeded rows were committed: make the next RefreshDatabase test start from a fresh schema.
        RefreshDatabaseState::$migrated = false;

        parent::tearDown();
    }

    public function test_demo_command_fills_every_flow_and_refuses_to_run_twice(): void
    {
        $this->artisan('koperasi:demo', ['--force' => true])->assertSuccessful();

        foreach (Demo::ACCOUNTS as $nrp => $account) {
            $user = User::where('nrp', $nrp)->firstOrFail();
            $this->assertTrue(Hash::check(Demo::PASSWORD, $user->password));
            $this->assertTrue($user->hasRole($account['role']));
        }

        $this->assertGreaterThan(100, DB::table('sales_transactions')->where('status', 'completed')->count());
        $this->assertSame(0, DB::table('stock')->where('current_stock', '<', 0)->count());
        $this->assertSame(0, DB::table('wallets')->where('balance', '<', 0)->count());
        $this->assertEqualsCanonicalizing(
            ['active', 'pending', 'closed'],
            DB::table('pinjaman')->distinct()->pluck('status')->all()
        );
        $this->assertGreaterThan(0, DB::table('simpanan_deposit_requests')->where('status', 'pending')->count());
        $this->assertGreaterThan(0, DB::table('cash_out_transactions')->where('status', 'pending')->count());
        $this->assertNull(DB::table('sales_transactions')->where('created_at', '>', now())->first(), 'no sale in the future');

        // The admin who ran it keeps their own account.
        $this->assertNotNull(User::where('nrp', '001')->first());

        $this->artisan('koperasi:demo', ['--force' => true])->assertFailed();
    }
}
