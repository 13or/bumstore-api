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
        Schema::create('credit_notes', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique(); // CN-YYYYMM-000001
            $table->foreignId('sale_id')->nullable()->constrained('sales')->nullOnDelete(); // avoir lié à une vente
            $table->foreignId('currency_id')->constrained('currencies')->restrictOnDelete();
            $table->decimal('total_amount', 18, 2)->default(0);
            $table->decimal('refunded_amount', 18, 2)->default(0); // montant remboursé
            $table->string('status')->default('ISSUED'); // ISSUED, PARTIAL, REFUNDED, CANCELED
            $table->text('reason')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('issued_at')->useCurrent();
            $table->timestamps();
            $table->index(['sale_id','issued_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('credit_notes');
    }
};
