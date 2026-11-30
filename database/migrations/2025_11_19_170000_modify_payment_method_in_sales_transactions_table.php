<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE sales_transactions DROP CONSTRAINT sales_transactions_payment_method_check');
        DB::statement("ALTER TABLE sales_transactions ADD CONSTRAINT sales_transactions_payment_method_check CHECK (payment_method IN ('cash', 'wallet'))");
    }

    public function down(): void
    {
        // The old, stricter schema cannot hold rows that only the new one allows.
        // Refuse instead of failing halfway or rewriting data.
        $blocking = DB::table('sales_transactions')->where('payment_method', 'wallet')->count();
        if ($blocking > 0) {
            throw new RuntimeException("Rollback dibatalkan: {$blocking} transaksi dibayar via wallet, yang tidak dikenal skema lama. Data tidak diubah.");
        }

        DB::statement('ALTER TABLE sales_transactions DROP CONSTRAINT sales_transactions_payment_method_check');
        DB::statement("ALTER TABLE sales_transactions ADD CONSTRAINT sales_transactions_payment_method_check CHECK (payment_method IN ('cash', 'credit_card'))");
    }
};
