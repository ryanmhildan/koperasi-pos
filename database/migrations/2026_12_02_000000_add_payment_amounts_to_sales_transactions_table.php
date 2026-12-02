<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What the customer handed over and the change given, so a receipt can be printed
 * (or reprinted) later. Null for sales made before this existed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_transactions', function (Blueprint $table) {
            $table->decimal('amount_paid', 15, 2)->nullable()->after('total_amount');
            $table->decimal('change_amount', 15, 2)->nullable()->after('amount_paid');
        });
    }

    public function down(): void
    {
        Schema::table('sales_transactions', function (Blueprint $table) {
            $table->dropColumn(['amount_paid', 'change_amount']);
        });
    }
};
