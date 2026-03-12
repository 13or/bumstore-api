<?php


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('accounting_account_maps', function (Blueprint $table) {
            $table->id();

            // clé logique utilisée par le code
            $table->string('key')->unique();
            // ex: cash_general, cash_pos, sales_revenue, ap_supplier

            $table->foreignId('ledger_account_id')
                ->constrained('ledger_accounts')
                ->cascadeOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_account_maps');
    }
};
