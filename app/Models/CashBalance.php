<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashBalance extends Model
{
    protected $fillable = ['cash_register_id','currency_id','balance'];
    protected $casts = ['balance' => 'decimal:2'];

    public function cashRegister()
    {
        return $this->belongsTo(CashRegister::class);
    }

    public function currency()
    {
        return $this->belongsTo(Currency::class);
    }
}
