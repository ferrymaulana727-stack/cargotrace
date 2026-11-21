<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShipmentException extends Model
{
    protected $fillable = [
        'shipment_id',
        'reported_by',
        'exception_type',
        'severity',
        'status',
        'description',
        'resolution_notes',
        'detected_at',
        'resolved_at',
    ];

    protected $casts = [
        'detected_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    // Exception ini terjadi pada shipment mana?
    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    // Exception ini dilaporkan oleh siapa?
    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    // Helper: apakah exception ini sudah selesai?
    public function isResolved(): bool
    {
        return $this->status === 'RESOLVED';
    }
}