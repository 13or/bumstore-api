<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashRegister extends Model
{
    protected $fillable = [
        'type',
        'point_of_sale_id',
        'name',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // ✅ SOLDES PAR DEVISE
    public function balances()
    {
        return $this->hasMany(CashBalance::class);
    }

    // ✅ TRANSACTIONS DE CAISSE
    public function transactions()
    {
        return $this->hasMany(CashTransaction::class);
    }

    // (optionnel)
    public function pointOfSale()
    {
        return $this->belongsTo(PointOfSale::class);
    }
}
