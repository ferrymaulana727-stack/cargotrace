<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShipmentItem extends Model
{
    protected $fillable = [
        'shipment_id',
        'item_name',
        'description',
        'quantity',
        'weight_kg',
        'hs_code',
        'declared_value',
        'currency',
    ];

    protected $casts = [
        'quantity'       => 'integer',
        'weight_kg'      => 'decimal:2',
        'declared_value' => 'decimal:2',
    ];

    // Item ini milik shipment mana?
    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }
}