<?php

namespace App\Policies;

use App\Models\User;
use App\Models\StockMovement;

class StockMovementPolicy
{
    public function view(User $user): bool
    {
        return $user->hasAnyRole(['ADMIN','STOCK_MANAGER']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['ADMIN','STOCK_MANAGER']);
    }

    public function delete(User $user, StockMovement $movement): bool
    {
        // Jamais supprimer un mouvement posté
        return $user->hasRole('ADMIN') && $movement->status === 'DRAFT';
    }
}
