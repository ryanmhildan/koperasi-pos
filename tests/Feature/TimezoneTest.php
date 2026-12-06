<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Times are WIB everywhere: in PHP and in SQL (now(), CURRENT_TIMESTAMP defaults). */
class TimezoneTest extends TestCase
{
    public function test_app_and_database_both_run_on_wib(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));

        if (config('database.default') !== 'pgsql') {
            $this->markTestSkipped('Database clock check needs PostgreSQL.');
        }

        $dbNow = \Carbon\Carbon::parse(DB::selectOne('select now()::timestamp as t')->t);
        $this->assertLessThan(60, abs($dbNow->diffInSeconds(now())), 'SQL now() must match PHP now().');
    }
}
