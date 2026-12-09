<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class TrackingService
{
    /**
     * Add a new tracking event to a shipment.
     *
     * Validates that occurred_at is not before the last recorded event.
     * Fires an audit log entry.
     *
     * @throws InvalidArgumentException
     */
    public function addEvent(
        Shipment $shipment,
        array $data,
        User $actor
    ): TrackingEvent {
        return DB::transaction(function () use ($shipment, $data, $actor): TrackingEvent {
            $shipment = Shipment::query()->lockForUpdate()->findOrFail($shipment->id);
            return $this->recordEvent($shipment, $data, $actor);
        });
    }

    private function recordEvent(Shipment $shipment, array $data, User $actor): TrackingEvent
    {
        if (isset($data['status']) && $data['status'] !== $shipment->status) {
            throw new InvalidArgumentException('Use the shipment status action before recording a checkpoint with that status.');
        }

        // Validate chronological order
        $lastEvent = $shipment->trackingEvents()->reorder('occurred_at', 'desc')->orderByDesc('id')->first();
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
            ->with(['location', 'createdBy:id,name'])
            ->orderBy('id', 'asc')
            ->get();
    }
}
