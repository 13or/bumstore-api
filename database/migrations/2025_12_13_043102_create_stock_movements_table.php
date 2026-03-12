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
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('motif_id')->constrained('motifs')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();

            // Source
            $table->foreignId('from_depot_id')->nullable()->constrained('depots')->nullOnDelete();
            $table->foreignId('from_point_of_sale_id')->nullable()->constrained('point_of_sales')->nullOnDelete();

            // Destination
            $table->foreignId('to_depot_id')->nullable()->constrained('depots')->nullOnDelete();
            $table->foreignId('to_point_of_sale_id')->nullable()->constrained('point_of_sales')->nullOnDelete();

            $table->string('direction'); // IN, OUT, TRANSFER
            $table->string('status')->default('POSTED'); // DRAFT, POSTED, CANCELED
            $table->string('reference')->nullable();
            $table->text('note')->nullable();
            $table->timestamp('moved_at')->useCurrent();

            $table->timestamps();

            $table->index(['direction','status','moved_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
