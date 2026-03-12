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
        Schema::create('motifs', function (Blueprint $table) {
            $table->id();
            $table->string('domain'); // STOCK, CASH
            $table->string('type');   // IN, OUT, TRANSFER
            $table->string('name');   // ex: "Achat fournisseur", "Perte", "Ajustement"
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['domain','type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('motifs');
    }
};
