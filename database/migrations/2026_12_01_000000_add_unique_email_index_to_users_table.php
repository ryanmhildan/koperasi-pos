<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Email was only checked for uniqueness in the forms. Enforce it in the database,
 * ignoring letter case, so two accounts cannot share an email (e.g. for password reset).
 */
return new class extends Migration
{
    public function up(): void
    {
        $duplicates = DB::table('users')
            ->selectRaw('lower(trim(email)) as email, count(*) as total')
            ->groupByRaw('lower(trim(email))')
            ->havingRaw('count(*) > 1')
            ->pluck('email');

        if ($duplicates->isNotEmpty()) {
            throw new RuntimeException(
                'Email ganda di tabel users, perbaiki dulu sebelum migrasi: ' . $duplicates->implode(', ')
            );
        }

        DB::table('users')->update(['email' => DB::raw('lower(trim(email))')]);
        DB::statement('CREATE UNIQUE INDEX users_email_lower_unique ON users (lower(email))');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS users_email_lower_unique');
    }
};
