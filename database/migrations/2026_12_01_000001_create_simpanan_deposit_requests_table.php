<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Members ask to deposit savings; the balance only changes once an admin confirms the money arrived.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('simpanan_deposit_requests', function (Blueprint $table) {
            $table->id('deposit_request_id');
            $table->foreignId('user_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $table->decimal('amount', 15, 2);
            $table->string('notes')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->string('reject_reason')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users', 'user_id')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('simpanan_deposit_requests');
    }
};
