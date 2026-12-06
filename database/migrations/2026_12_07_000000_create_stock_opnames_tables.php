<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stock counts (stock opname): who counted which location when, and for every counted product
 * the recorded stock, the counted stock, the difference, its reason and its value.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_opnames', function (Blueprint $table) {
            $table->id('opname_id');
            $table->foreignId('location_id')->constrained('locations', 'location_id')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users', 'user_id')->restrictOnDelete();
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_opname_items', function (Blueprint $table) {
            $table->id('opname_item_id');
            $table->foreignId('opname_id')->constrained('stock_opnames', 'opname_id')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products', 'product_id')->restrictOnDelete();
            $table->integer('system_qty');
            $table->integer('counted_qty');
            $table->integer('difference');            // counted - system; negative = missing
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->decimal('value', 15, 2)->default(0); // difference x unit cost
            $table->string('reason', 30)->nullable();
            $table->string('note')->nullable();
            $table->timestamps();

            $table->unique(['opname_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_opname_items');
        Schema::dropIfExists('stock_opnames');
    }
};
