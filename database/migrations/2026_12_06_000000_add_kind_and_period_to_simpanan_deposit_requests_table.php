<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Which savings a deposit request is for (pokok / wajib / sukarela) and, for simpanan wajib,
 * which month it pays. Existing requests are classified from their notes where possible.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('simpanan_deposit_requests', function (Blueprint $table) {
            $table->string('kind', 20)->default('sukarela')->after('amount');
            $table->date('period')->nullable()->after('kind'); // first day of the month paid (wajib only)
        });

        DB::table('simpanan_deposit_requests')->where('notes', 'ilike', '%pokok%')->update(['kind' => 'pokok']);
        DB::table('simpanan_deposit_requests')->where('notes', 'ilike', '%wajib%')
            ->update(['kind' => 'wajib', 'period' => DB::raw("date_trunc('month', created_at)::date")]);
    }

    public function down(): void
    {
        Schema::table('simpanan_deposit_requests', function (Blueprint $table) {
            $table->dropColumn(['kind', 'period']);
        });
    }
};
