<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Carrier extends Model
{
    protected $fillable = [
        'code',
        'name',
        'type',
        'contact_email',
        'contact_phone',
        'website',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // Satu Carrier membawa banyak Shipment
    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }
}