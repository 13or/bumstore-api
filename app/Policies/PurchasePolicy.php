<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Purchase;

class PurchasePolicy
{
    public function view(User $user, Purchase $purchase): bool
    {
        return $user->hasAnyRole(['ADMIN','STOCK_MANAGER']);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('ADMIN');
    }

    public function post(User $user, Purchase $purchase): bool
    {
        return $user->hasRole('ADMIN') && $purchase->status === 'DRAFT';
    }

    public function pay(User $user, Purchase $purchase): bool
    {
        return $user->hasRole('ADMIN') && in_array($purchase->status, ['POSTED','PARTIAL']);
    }

    public function return(User $user, Purchase $purchase): bool
    {
        return $user->hasRole('ADMIN') && $purchase->status === 'PAID';
    }
}
