<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class InvoiceNumberGenerator
{
    public function next(): string
    {
        return DB::transaction(function () {

            $period = now()->format('Ym');

            $row = DB::table('invoice_sequences')
                ->where('period', $period)
                ->lockForUpdate()
                ->first();

            if (!$row) {
                DB::table('invoice_sequences')->insert([
                    'period' => $period,
                    'last_number' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $row = DB::table('invoice_sequences')
                    ->where('period', $period)
                    ->lockForUpdate()
                    ->first();
            }

            $next = $row->last_number + 1;

            DB::table('invoice_sequences')
                ->where('id', $row->id)
                ->update([
                    'last_number' => $next,
                    'updated_at' => now(),
                ]);

            return sprintf('INV-%s-%06d', $period, $next);
        });
    }
}
