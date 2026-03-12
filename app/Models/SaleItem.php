<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SaleItem extends Model
{
    use HasFactory;

    protected $hidden = ['sale'];

    protected $fillable = [
        'sale_id',
        'product_id',
        'unit_id',
        'qty',
        'unit_price',
        'line_total',
    ];

    protected $casts = [
        'qty' => 'float',
        'unit_price' => 'float',
        'line_total' => 'float',
    ];

    public function sale()
    {
        return $this->belongsTo(Sale::class);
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
