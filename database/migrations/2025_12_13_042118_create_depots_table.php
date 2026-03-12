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
        Schema::create('depots', function (Blueprint $table) {
            $table->id();
            // Informations principales
            $table->string('name');
            $table->string('code')->unique(); // ex: DEPOT-CENTRAL
            $table->string('address')->nullable();

            // État
            $table->boolean('is_active')->default(true);

            // Métadonnées
            $table->timestamps();

            // Index utiles
            $table->index('code');
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('depots');
    }
};
