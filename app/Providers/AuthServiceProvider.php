<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use App\Models\{
    Sale, Purchase, StockMovement, CashTransaction, User
};
use App\Policies\{
    SalePolicy, PurchasePolicy, StockMovementPolicy, CashTransactionPolicy, UserPolicy
};

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        Sale::class => SalePolicy::class,
        Purchase::class => PurchasePolicy::class,
        StockMovement::class => StockMovementPolicy::class,
        CashTransaction::class => CashTransactionPolicy::class,
        User::class => UserPolicy::class,
    ];
}
