<?php

namespace App\Policies;

use App\Models\User;

class CashTransactionPolicy
{
    public function view(User $user): bool
    {
        return $user->hasRole('ADMIN');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('ADMIN');
    }
}
