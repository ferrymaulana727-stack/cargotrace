<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // Helper: cek apakah user adalah admin
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    // Helper: cek apakah user adalah operator
    public function isOperator(): bool
    {
        return $this->role === 'operator';
    }

    // Helper: cek apakah user adalah customer
    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    // Shipments milik customer ini
    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'customer_id');
    }

    // Notifikasi untuk user ini
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    // Audit log actions oleh user ini
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    // Tracking events yang dicatat oleh user ini
    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class, 'created_by');
    }

    // Exceptions yang dilaporkan oleh user ini
    public function reportedExceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class, 'reported_by');
    }
}
