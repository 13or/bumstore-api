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
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->nullable()->unique();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('client_name')->nullable();
            $table->foreignId('point_of_sale_id')->constrained('point_of_sales')->restrictOnDelete();
            $table->foreignId('seller_id')->constrained('users')->restrictOnDelete();

            $table->foreignId('currency_id')->constrained('currencies')->restrictOnDelete();
            $table->decimal('total_amount', 18, 2)->default(0);

            $table->string('sale_type')->default('NORMAL'); // NORMAL, CREDIT
            $table->string('status')->default('PAID');      // PAID, PARTIAL, UNPAID, CANCELED (évolution)
            $table->string('invoice_status')->default('DRAFT'); // DRAFT, ISSUED, CANCELED
            $table->decimal('paid_amount', 18, 2)->default(0);

            $table->timestamp('sold_at')->useCurrent();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['sold_at']);
            $table->index(['point_of_sale_id','sold_at']);
            $table->index(['status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
