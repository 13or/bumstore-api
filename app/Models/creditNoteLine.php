<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class creditNoteLine extends Model
{
    protected $fillable = ['credit_note_id','product_id','unit_id','qty','unit_price','line_total'];
    protected $casts = [
        'qty' => 'decimal:3',
        'unit_price' => 'decimal:2',
        'line_total' => 'decimal:2',
    ];

    public function creditNote(){ return $this->belongsTo(CreditNote::class); }
    public function product(){ return $this->belongsTo(Product::class); }
    public function unit(){ return $this->belongsTo(Unit::class); }
}
