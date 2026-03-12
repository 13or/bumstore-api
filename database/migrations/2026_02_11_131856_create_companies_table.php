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
        Schema::create('companies', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->string('address')->nullable();

            $table->string('bank_account')->nullable(); // numéro compte bancaire
            $table->string('idnat')->nullable();
            $table->string('rccm')->nullable();
            $table->string('tax_number')->nullable(); // numéro impôt

            $table->string('phone')->nullable();
            $table->string('whatsapp')->nullable();
            $table->string('email')->nullable();

            // réseaux sociaux
            $table->string('facebook_url')->nullable();
            $table->string('instagram_url')->nullable();
            $table->string('tiktok_url')->nullable();
            $table->string('x_url')->nullable();        // Twitter/X
            $table->string('youtube_url')->nullable();
            $table->string('website_url')->nullable();

            // logo
            $table->string('logo_path')->nullable(); // storage path

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
