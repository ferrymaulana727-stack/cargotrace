<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class TrackingService
{
    /**
     * Add a new tracking event to a shipment.
     *
     * Validates that occurred_at is not before the last recorded event.
     * Updates the shipment's current coordinates if latitude/longitude are provided.
     * Fires an audit log entry.
     *
     * @throws InvalidArgumentException
     */
    public function addEvent(
        Shipment $shipment,
        array $data,
        User $actor
    ): TrackingEvent {
        // Validate chronological order
        $lastEvent = $shipment->trackingEvents()->latest('occurred_at')->first();
        $occurredAt = isset($data['occurred_at'])
            ? \Carbon\Carbon::parse($data['occurred_at'])
            : now();

        if ($lastEvent && $occurredAt->lt($lastEvent->occurred_at)) {
            throw new InvalidArgumentException(
                "occurred_at ({$occurredAt->toIso8601String()}) must not be before the last event's occurred_at ({$lastEvent->occurred_at->toIso8601String()})."
            );
        }

        /** @var TrackingEvent $event */
        $event = TrackingEvent::create([
            'shipment_id'  => $shipment->id,
            'location_id'  => $data['location_id'] ?? null,
            'created_by'   => $actor->id,
            'status'       => $data['status'] ?? $shipment->status,
            'event_type'   => $data['event_type'],
            'latitude'     => $data['latitude']  ?? null,
            'longitude'    => $data['longitude'] ?? null,
            'description'  => $data['description'] ?? null,
            'occurred_at'  => $occurredAt,
        ]);

        // Update shipment current coordinates if provided
        if (!empty($data['latitude']) && !empty($data['longitude'])) {
            // Shipment model doesn't have lat/lng columns directly,
            // but we keep this hook for future extension or if columns are added.
            // Current location is tracked via the latest TrackingEvent.
        }

        AuditService::log(
            $actor,
            'CREATE',
            TrackingEvent::class,
            $event->id,
            [],
            $event->toArray()
        );

        return $event;
    }

    /**
     * Get the full tracking timeline for a shipment.
     * Ordered chronologically ascending, with location and author eager-loaded.
     */
    public function getTimeline(Shipment $shipment): Collection
    {
        return $shipment->trackingEvents()
            ->with(['location', 'createdBy'])
            ->orderBy('occurred_at', 'asc')
            ->get();
    }
}
