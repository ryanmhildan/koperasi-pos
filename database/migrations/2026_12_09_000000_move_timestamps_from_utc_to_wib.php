<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The app ran on UTC until now and moves to WIB. Timestamp columns store wall-clock time without a
 * zone, so every existing value is rewritten from UTC to WIB (+7 hours); otherwise old sales,
 * shifts and logs would show 7 hours early. Date-only columns are left as they were.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->shift('UTC', 'Asia/Jakarta');
    }

    public function down(): void
    {
        $this->shift('Asia/Jakarta', 'UTC');
    }

    private function shift(string $from, string $to): void
    {
        $columns = DB::select("
            select table_name, column_name from information_schema.columns
            where table_schema = current_schema() and data_type = 'timestamp without time zone'
            order by table_name, column_name");

        foreach (collect($columns)->groupBy('table_name') as $table => $cols) {
            $sets = $cols->map(fn ($c) => sprintf('"%1$s" = ("%1$s" at time zone \'%2$s\') at time zone \'%3$s\'', $c->column_name, $from, $to))->implode(', ');
            DB::statement(sprintf('update "%s" set %s', $table, $sets));
        }
    }
};
