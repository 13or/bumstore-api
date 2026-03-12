<?php

namespace App\Console\Commands;

use App\Models\Sale;
use App\Models\User;
use App\Notifications\CreditSalesNotification;
use Illuminate\Console\Command;

class CheckCreditSales extends Command
{
    protected $signature = 'bumstore:check-credit-sales';
    protected $description = 'Notifier ventes à crédit non soldées';

    public function handle(): int
    {
        $rows = Sale::with(['currency','pointOfSale'])
            ->where('sale_type', 'CREDIT')
            ->whereIn('status', ['UNPAID','PARTIAL'])
            ->orderByDesc('sold_at')
            ->limit(50)
            ->get();

        if ($rows->isEmpty()) return self::SUCCESS;

        $payload = $rows->map(fn($s) => [
            'sale_id' => $s->id,
            'pos' => $s->pointOfSale?->name,
            'currency' => $s->currency?->code,
            'total' => (float)$s->total_amount,
            'paid' => (float)$s->paid_amount,
            'remaining' => max(0, (float)$s->total_amount - (float)$s->paid_amount),
            'sold_at' => optional($s->sold_at)->toDateTimeString(),
            'customer_name' => $s->customer_name,
        ])->values()->all();

        foreach (User::role('ADMIN')->get() as $admin) {
            $admin->notify(new CreditSalesNotification($payload));
        }

        return self::SUCCESS;
    }
}
