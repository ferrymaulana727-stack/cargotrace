<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shipment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'shipment_number',
        'scenario_config_id',
        'customer_id',
        'carrier_id',
        'origin_location_id',
        'destination_location_id',
        'cargo_type',
        'weight_kg',
        'volume_cbm',
        'status',
        'expected_departure',
        'expected_arrival',
        'estimated_arrival',
        'actual_arrival',
        'is_delayed',
        'delay_duration_minutes',
        'delay_severity',
        'delay_reason',
        'notes',
    ];

    protected $casts = [
        'expected_departure'    => 'datetime',
        'expected_arrival'      => 'datetime',
        'estimated_arrival'     => 'datetime',
        'actual_arrival'        => 'datetime',
        'is_delayed'            => 'boolean',
        'weight_kg'             => 'decimal:2',
        'volume_cbm'            => 'decimal:3',
        'delay_duration_minutes'=> 'integer',
    ];

    // Daftar status yang valid dan urutan transisinya
    const STATUS_FLOW = [
        'CREATED'    => ['BOOKED'],
        'BOOKED'     => ['PICKED_UP'],
        'PICKED_UP'  => ['IN_TRANSIT'],
        'IN_TRANSIT' => ['DELIVERED'],
        'DELIVERED'  => [], // Status terminal, tidak bisa mundur
    ];

    // Cek apakah transisi status diperbolehkan
    public function canTransitionTo(string $newStatus): bool
    {
        return in_array($newStatus, self::STATUS_FLOW[$this->status] ?? []);
    }

    // --- RELASI KE TABEL LAIN ---

    // Shipment ini mengikuti skenario mana (A/B/C)?
    public function exceedsScenarioThreshold(): bool
    {
        $hours = $this->scenarioConfig?->delay_threshold_hours ?? 12;

        return $this->delay_duration_minutes > $hours * 60;
    }

    public function scenarioConfig(): BelongsTo
    {
        return $this->belongsTo(ScenarioConfig::class);
    }

    // Shipment ini dimiliki oleh customer mana?
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    // Shipment ini diangkut oleh carrier mana?
    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    // Lokasi asal pengiriman
    public function originLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'origin_location_id');
    }

    // Lokasi tujuan pengiriman
    public function destinationLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destination_location_id');
    }

    // Daftar barang dalam kiriman ini
    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }

    // Riwayat perjalanan kiriman ini
    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class)->orderBy('occurred_at', 'asc');
    }

    // Kendala/exception yang dialami kiriman ini
    public function exceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class);
    }

    // Notifikasi terkait kiriman ini
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }
}