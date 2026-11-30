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
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('selling_price', 15, 2)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The old, stricter schema cannot hold rows that only the new one allows.
        // Refuse instead of failing halfway or rewriting data.
        $blocking = DB::table('products')->whereNull('selling_price')->count();
        if ($blocking > 0) {
            throw new RuntimeException("Rollback dibatalkan: {$blocking} produk belum punya selling_price, padahal kolom lama wajib diisi. Data tidak diubah.");
        }

        Schema::table('products', function (Blueprint $table) {
            $table->decimal('selling_price', 15, 2)->nullable(false)->change();
        });
    }
};