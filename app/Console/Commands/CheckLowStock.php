<?php

namespace App\Console\Commands;

use App\Models\StockBalance;
use App\Models\User;
use App\Notifications\LowStockNotification;
use Illuminate\Console\Command;

class CheckLowStock extends Command
{
    protected $signature = 'bumstore:check-low-stock';
    protected $description = 'Notifier si stock sous min';

    public function handle(): int
    {
        $rows = StockBalance::with(['product','unit','depot','pointOfSale'])
            ->whereNotNull('min_qty')
            ->whereColumn('qty', '<', 'min_qty')
            ->get();

        if ($rows->isEmpty()) return self::SUCCESS;

        $payload = $rows->map(fn($b) => [
            'product' => $b->product?->name,
            'unit' => $b->unit?->symbol,
            'qty' => (float)$b->qty,
            'min' => (float)$b->min_qty,
            'location' => $b->depot?->name ? ('DEPOT: '.$b->depot->name) : ('POS: '.$b->pointOfSale?->name),
        ])->values()->all();

        $admins = User::role('ADMIN')->get();
        foreach ($admins as $admin) {
            $admin->notify(new LowStockNotification($payload));
        }

        return self::SUCCESS;
    }
}
