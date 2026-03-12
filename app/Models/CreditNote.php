<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class creditNote extends Model
{
    protected $fillable = [
        'number','sale_id','currency_id','total_amount','refunded_amount',
        'status','reason','created_by','issued_at'
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'refunded_amount' => 'decimal:2',
        'issued_at' => 'datetime',
    ];

    public function sale(){ return $this->belongsTo(Sale::class); }
    public function lines(){ return $this->hasMany(CreditNoteLine::class); }
    public function currency(){ return $this->belongsTo(Currency::class); }
    public function creator(){ return $this->belongsTo(User::class, 'created_by'); }
}
