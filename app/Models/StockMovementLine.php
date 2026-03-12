<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockMovementLine extends Model
{
    use HasFactory;

    protected $hidden = ['stockMovement'];

    protected $fillable = [
        'stock_movement_id',
        'product_id',
        'unit_id',
        'qty',
    ];

    protected $casts = [
        'qty' => 'float',
    ];

    public function stockMovement()
    {
        return $this->belongsTo(StockMovement::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }
}
