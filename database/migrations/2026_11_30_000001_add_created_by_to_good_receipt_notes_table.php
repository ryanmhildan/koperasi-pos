<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('good_receipt_notes', function (Blueprint $table) {
            // Nullable: GRNs saved before this column existed have no recorded creator.
            $table->foreignId('created_by')->nullable()->after('reference_number')
                ->constrained('users', 'user_id'); // restrict: keep the audit trail if someone tries to delete the user
        });
    }

    public function down(): void
    {
        Schema::table('good_receipt_notes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
        });
    }
};
