<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('stock_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();

            $table->foreignId('depot_id')->nullable()->constrained('depots')->nullOnDelete();
            $table->foreignId('point_of_sale_id')->nullable()->constrained('point_of_sales')->nullOnDelete();

            $table->decimal('qty', 18, 3)->default(0);
            $table->decimal('min_qty', 18, 3)->nullable();
            $table->decimal('max_qty', 18, 3)->nullable();
            $table->timestamps();

            $table->unique(['product_id','unit_id','depot_id','point_of_sale_id'], 'uniq_stock_location');

            $table->index(['product_id','depot_id']);
            $table->index(['product_id','point_of_sale_id']);

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_balances');
    }
};
