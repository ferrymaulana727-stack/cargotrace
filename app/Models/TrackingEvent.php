<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrackingEvent extends Model
{
    protected $fillable = [
        'shipment_id',
        'location_id',
        'created_by',
        'status',
        'event_type',
        'latitude',
        'longitude',
        'description',
        'occurred_at',
    ];

    protected $casts = [
        'occurred_at' => 'datetime',
        'latitude'    => 'decimal:7',
        'longitude'   => 'decimal:7',
    ];

    // Event ini milik shipment mana?
    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    // Event ini terjadi di lokasi mana?
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    // Event ini dicatat oleh siapa?
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}