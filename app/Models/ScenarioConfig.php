<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScenarioConfig extends Model
{
    protected $fillable = [
        'code',
        'name',
        'route_description',
        'delay_threshold_hours',
        'primary_exception_type',
        'kpi_metric_name',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'delay_threshold_hours' => 'integer',
    ];

    // Satu ScenarioConfig dimiliki oleh banyak Shipment
    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }
}