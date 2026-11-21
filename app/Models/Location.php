<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    protected $fillable = [
        'code',
        'name',
        'city',
        'country',
        'country_code',
        'latitude',
        'longitude',
        'type',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'latitude'  => 'decimal:7',
        'longitude' => 'decimal:7',
    ];

    // Lokasi ini dipakai sebagai asal (origin) oleh banyak Shipment
    public function shipmentsAsOrigin(): HasMany
    {
        return $this->hasMany(Shipment::class, 'origin_location_id');
    }

    // Lokasi ini dipakai sebagai tujuan (destination) oleh banyak Shipment
    public function shipmentsAsDestination(): HasMany
    {
        return $this->hasMany(Shipment::class, 'destination_location_id');
    }

    // Lokasi ini disinggahi oleh banyak TrackingEvent
    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class);
    }
}