<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LedgerAccount extends Model
{
    protected $fillable = ['code','name','type','is_active'];
    protected $casts = ['is_active' => 'boolean'];

    public function lines()
    {
        return $this->hasMany(JournalLine::class);
    }
}
