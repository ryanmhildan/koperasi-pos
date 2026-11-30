<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('sales_transactions', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The old, stricter schema cannot hold rows that only the new one allows.
        // Refuse instead of failing halfway or rewriting data.
        $blocking = DB::table('sales_transactions')->whereNull('user_id')->count();
        if ($blocking > 0) {
            throw new RuntimeException("Rollback dibatalkan: {$blocking} transaksi tanpa user_id (penjualan non-anggota), padahal kolom lama wajib diisi. Data tidak diubah.");
        }

        Schema::table('sales_transactions', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable(false)->change();
        });
    }
};