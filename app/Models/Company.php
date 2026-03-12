<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    protected $fillable = [
        'name',
        'address',
        'bank_account',
        'idnat',
        'rccm',
        'tax_number',
        'phone',
        'whatsapp',
        'email',
        'facebook_url',
        'instagram_url',
        'tiktok_url',
        'x_url',
        'youtube_url',
        'website_url',
        'logo_path',
    ];

    protected $appends = ['logo_url'];

    public function getLogoUrlAttribute(): ?string
    {
        if (!$this->logo_path) return null;
        return asset('storage/'.$this->logo_path);
    }
}
