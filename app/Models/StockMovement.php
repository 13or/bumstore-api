<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $fillable = [
        'motif_id',
        'created_by',
        'from_depot_id',
        'from_point_of_sale_id',
        'to_depot_id',
        'to_point_of_sale_id',
        'direction',
        'status',
        'reference',
        'note',
        'moved_at',
    ];

    protected $casts = [
        'moved_at' => 'datetime',
    ];

    public function lines()
    {
        return $this->hasMany(StockMovementLine::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function motif()
    {
        return $this->belongsTo(Motif::class);
    }
}
