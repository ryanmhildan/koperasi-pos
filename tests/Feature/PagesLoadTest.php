<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Smoke test: every page in the app opens for a user allowed to see it. Catches a page that
 * still depends on something that was renamed or removed.
 *
 * WARNING: this wipes the database configured for the test run. See README > Pengujian.
 */
class PagesLoadTest extends TestCase
{
    use RefreshDatabase;

    /** Routes that are not pages: downloads, sign-in flow, framework endpoints. */
    private const SKIP = ['report.sales.export', 'logout', 'verification.verify', 'password.reset', 'storage.local'];

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') !== 'pgsql') {
            $this->markTestSkipped('Migrations require PostgreSQL.');
        }

        $this->seed();
    }

    public function test_every_app_page_opens_for_admin(): void
    {
        $admin = User::where('nrp', '001')->firstOrFail();
        $checked = 0;

        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();
            $middleware = $route->gatherMiddleware();
            if (!$name || !in_array('GET', $route->methods(), true) || in_array($name, self::SKIP, true)
                || !in_array('auth', $middleware, true) || str_contains($route->uri(), '{')) {
                continue;
            }

            $this->actingAs($admin)->get(route($name))->assertOk();
            $checked++;
        }

        $this->assertGreaterThan(25, $checked, 'Expected to visit the app pages.');
    }
}
