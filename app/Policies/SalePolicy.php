<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Sale;

class SalePolicy
{
    public function view(User $user, Sale $sale): bool
    {
        if ($user->hasRole('ADMIN')) {
            return true;
        }

        // vendeur : seulement son POS
        if ($user->hasRole('SELLER')) {
            return $sale->point_of_sale_id === $user->point_of_sale_id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['ADMIN','SELLER']);
    }

    public function update(User $user, Sale $sale): bool
    {
        // impossible de modifier une vente payée
        if ($sale->status === 'PAID') {
            return false;
        }

        return $user->hasRole('ADMIN');
    }

    public function delete(User $user, Sale $sale): bool
    {
        // jamais supprimer une vente payée
        return $user->hasRole('ADMIN') && $sale->status !== 'PAID';
    }
}
