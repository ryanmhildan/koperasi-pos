<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE pinjaman DROP CONSTRAINT pinjaman_status_check');
        DB::statement("ALTER TABLE pinjaman ADD CONSTRAINT pinjaman_status_check CHECK (status IN ('active', 'closed', 'pending'))");
        DB::statement("ALTER TABLE pinjaman ALTER COLUMN status SET DEFAULT 'pending'");
    }

    public function down(): void
    {
        // The old, stricter schema cannot hold rows that only the new one allows.
        // Refuse instead of failing halfway or rewriting data.
        $blocking = DB::table('pinjaman')->where('status', 'pending')->count();
        if ($blocking > 0) {
            throw new RuntimeException("Rollback dibatalkan: {$blocking} pinjaman berstatus 'pending', yang tidak dikenal skema lama. Data tidak diubah.");
        }

        DB::statement('ALTER TABLE pinjaman DROP CONSTRAINT pinjaman_status_check');
        DB::statement("ALTER TABLE pinjaman ADD CONSTRAINT pinjaman_status_check CHECK (status IN ('active', 'closed'))");
        DB::statement("ALTER TABLE pinjaman ALTER COLUMN status SET DEFAULT 'active'");
    }
};
