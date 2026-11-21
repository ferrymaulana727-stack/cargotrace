<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;

class ExceptionService
{
    public function __construct(
        private readonly AuditService $auditService
    ) {}

    /**
     * Create a new shipment exception.
     */
    public function createException(
        Shipment $shipment,
        array $data,
        User $reporter
    ): ShipmentException {
        /** @var ShipmentException $exception */
        $exception = $shipment->exceptions()->create([
            'reported_by'    => $reporter->id,
            'exception_type' => $data['exception_type'],
            'severity'       => $data['severity'],
            'status'         => $data['status'] ?? 'OPEN',
            'description'    => $data['description'],
            'detected_at'    => $data['detected_at'] ?? now(),
        ]);

        AuditService::log(
            $reporter,
            'CREATE',
            ShipmentException::class,
            $exception->id,
            [],
            $exception->toArray()
        );

        return $exception;
    }

    /**
     * Update an existing shipment exception.
     */
    public function updateException(
        ShipmentException $exception,
        array $data,
        User $actor
    ): ShipmentException {
        $old = $exception->toArray();

        $updateData = array_filter([
            'exception_type'   => $data['exception_type']   ?? null,
            'severity'         => $data['severity']         ?? null,
            'status'           => $data['status']           ?? null,
            'description'      => $data['description']      ?? null,
            'resolution_notes' => $data['resolution_notes'] ?? null,
        ], fn ($v) => $v !== null);

        // Auto-set resolved_at when status changes to RESOLVED
        if (isset($data['status']) && $data['status'] === 'RESOLVED' && !$exception->resolved_at) {
            $updateData['resolved_at'] = $data['resolved_at'] ?? now();
        }

        $exception->update($updateData);
        $exception->refresh();

        AuditService::log(
            $actor,
            'UPDATE',
            ShipmentException::class,
            $exception->id,
            $old,
            $exception->toArray()
        );

        return $exception;
    }
}
