<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExceptionService
{
    /**
     * Create a new shipment exception.
     */
    public function createException(
        Shipment $shipment,
        array $data,
        User $reporter
    ): ShipmentException {
        return DB::transaction(fn () => $this->recordException($shipment, $data, $reporter));
    }

    private function recordException(Shipment $shipment, array $data, User $reporter): ShipmentException
    {
        /** @var ShipmentException $exception */
        $exception = $shipment->exceptions()->create([
            'reported_by'    => $reporter->id,
            'exception_type' => $data['exception_type'],
            'severity'       => $data['severity'],
            'status'         => 'OPEN',
            'description'    => $data['description'],
            'detected_at'    => $data['detected_at'] ?? now(),
            'resolution_notes' => $data['resolution_notes'] ?? null,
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
        return DB::transaction(function () use ($exception, $data, $actor): ShipmentException {
            $exception = ShipmentException::query()->lockForUpdate()->findOrFail($exception->id);
            return $this->applyUpdate($exception, $data, $actor);
        });
    }

    private function applyUpdate(ShipmentException $exception, array $data, User $actor): ShipmentException
    {
        $old = $exception->toArray();

        $updateData = array_filter([
            'exception_type'   => $data['exception_type']   ?? null,
            'severity'         => $data['severity']         ?? null,
            'status'           => $data['status']           ?? null,
            'description'      => $data['description']      ?? null,
            'resolution_notes' => $data['resolution_notes'] ?? null,
        ], fn ($v) => $v !== null);

        $status = $data['status'] ?? $exception->status;
        if ($status === 'RESOLVED') {
            $resolvedAt = Carbon::parse($data['resolved_at'] ?? $exception->resolved_at ?? now());
            if ($resolvedAt->lt($exception->detected_at) || $resolvedAt->isFuture()) {
                throw ValidationException::withMessages(['resolved_at' => 'Resolution must be between detection and now.']);
            }
            $updateData['resolved_at'] = $resolvedAt;
        } else {
            if (!empty($data['resolved_at'])) {
                throw ValidationException::withMessages(['resolved_at' => 'Resolve the exception before setting its resolution time.']);
            }
            $updateData['resolved_at'] = null;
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
