<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashTransaction extends Model
{
    protected $fillable = [
        'cash_register_id',
        'motif_id',
        'currency_id',
        'created_by',
        'direction',
        'amount',
        'reference',
        'note',
        'referenceable_type',
        'referenceable_id',
        'transacted_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'transacted_at' => 'datetime',
    ];
    public function referenceable()
    {
        return $this->morphTo();
    }


    // ✅ DEVISE
    public function currency()
    {
        return $this->belongsTo(Currency::class);
    }

    // ✅ UTILISATEUR CRÉATEUR
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ✅ MOTIF
    public function motif()
    {
        return $this->belongsTo(Motif::class);
    }

    // ✅ CAISSE
    public function cashRegister()
    {
        return $this->belongsTo(CashRegister::class);
    }
}
