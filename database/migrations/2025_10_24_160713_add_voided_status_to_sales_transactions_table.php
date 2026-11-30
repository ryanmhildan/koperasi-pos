<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement('ALTER TABLE sales_transactions DROP CONSTRAINT sales_transactions_status_check');
        DB::statement("ALTER TABLE sales_transactions ADD CONSTRAINT sales_transactions_status_check CHECK (status IN ('completed', 'void', 'voided'))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The old, stricter schema cannot hold rows that only the new one allows.
        // Refuse instead of failing halfway or rewriting data.
        $blocking = DB::table('sales_transactions')->where('status', 'voided')->count();
        if ($blocking > 0) {
            throw new RuntimeException("Rollback dibatalkan: {$blocking} transaksi berstatus 'voided', yang tidak dikenal skema lama. Data tidak diubah.");
        }

        DB::statement('ALTER TABLE sales_transactions DROP CONSTRAINT sales_transactions_status_check');
        DB::statement("ALTER TABLE sales_transactions ADD CONSTRAINT sales_transactions_status_check CHECK (status IN ('completed', 'void'))");
    }
};
