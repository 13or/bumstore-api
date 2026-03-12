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
        Schema::create('cash_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_register_id')->constrained('cash_registers')->cascadeOnDelete();
            $table->foreignId('motif_id')->constrained('motifs')->restrictOnDelete();
            $table->foreignId('currency_id')->constrained('currencies')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();

            $table->string('direction'); // IN, OUT
            $table->decimal('amount', 18, 2);
            $table->string('reference')->nullable();
            $table->text('note')->nullable();

            // Lier à une vente/achat si tu veux
            $table->nullableMorphs('referenceable'); // referenceable_type, referenceable_id

            $table->timestamp('transacted_at')->useCurrent();
            $table->timestamps();

            $table->index(['cash_register_id','transacted_at']);
            $table->index(['currency_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cash_transactions');
    }
};
