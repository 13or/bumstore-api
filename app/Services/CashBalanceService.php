<?php

namespace App\Services;

use App\Models\{CashBalance, CashTransaction};
use Illuminate\Support\Facades\DB;

class CashBalanceService
{
    public function apply(CashTransaction $tx): void
    {
        DB::transaction(function () use ($tx) {
            $bal = CashBalance::firstOrCreate([
                'cash_register_id' => $tx->cash_register_id,
                'currency_id' => $tx->currency_id,
            ], [
                'balance' => 0
            ]);

            $delta = $tx->direction === 'IN' ? (float)$tx->amount : -1 * (float)$tx->amount;

            $bal->balance = (float)$bal->balance + $delta;
            $bal->save();
        });
    }
}
