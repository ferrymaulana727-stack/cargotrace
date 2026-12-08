<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ShipmentService
{
    public function __construct(
        private readonly TrackingService     $trackingService,
        private readonly NotificationService $notificationService,
        private readonly EtaService          $etaService,
    ) {}

    /**
     * Generate a unique shipment number in CT-YYYY-NNNNN format.
     */
    public function generateShipmentNumber(): string
    {
        $year = now()->year;
        $prefix = "CT-{$year}-";

        // Find the highest existing sequence for this year across any SQL dialect
        $numbers = Shipment::withTrashed()
            ->where('shipment_number', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->pluck('shipment_number');

        $sequence = 1;
        foreach ($numbers as $num) {
            $parts = explode('-', $num);
            $val   = (int) end($parts);
            if ($val >= $sequence) {
                $sequence = $val + 1;
            }
        }

        return $prefix . str_pad((string) $sequence, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Create a new shipment with its items inside a DB transaction.
     * Fires an audit log on success.
     *
     * @param array $data  Must contain shipment fields + optional 'items' array.
     */
    public function createShipment(array $data, User $operator): Shipment
    {
        return DB::transaction(function () use ($data, $operator): Shipment {
            $items = $data['items'] ?? [];
            unset($data['items']);

            $data['shipment_number'] = $this->generateShipmentNumber();
            $data['status']          = $data['status'] ?? 'CREATED';

            /** @var Shipment $shipment */
            $shipment = Shipment::create($data);

            foreach ($items as $itemData) {
                if (empty($itemData['item_name']) && !empty($itemData['description'])) {
                    $itemData['item_name'] = $itemData['description'];
                }
                $shipment->items()->create($itemData);
            }

            AuditService::log(
                $operator,
                'CREATE',
                Shipment::class,
                $shipment->id,
                [],
                $shipment->load('items')->toArray()
            );

            return $shipment;
        });
    }

    /**
     * Transition a shipment to a new status.
     *
     * Validates the transition against STATUS_FLOW, creates a tracking event,
     * fires a notification for the customer, and logs the action.
     *
     * @throws InvalidArgumentException if the transition is not allowed.
     */
    public function updateStatus(
        Shipment $shipment,
        string $newStatus,
        User $actor
    ): bool {
        if (!$shipment->canTransitionTo($newStatus)) {
            $allowed = implode(', ', Shipment::STATUS_FLOW[$shipment->status] ?? []);
            throw new InvalidArgumentException(
                "Cannot transition shipment from '{$shipment->status}' to '{$newStatus}'. "
                . "Allowed: [{$allowed}]."
            );
        }

        return DB::transaction(function () use ($shipment, $newStatus, $actor): bool {
            $old = $shipment->toArray();

            $shipment->update(['status' => $newStatus]);

            // Create a system tracking event for the status change
            $this->trackingService->addEvent($shipment, [
                'event_type'  => 'STATUS_CHANGE',
                'status'      => $newStatus,
                'description' => "Status changed to {$newStatus}.",
                'occurred_at' => now(),
            ], $actor);

            // Update delay info whenever status changes
            $this->etaService->updateShipmentDelayStatus($shipment);

            // Notify the customer
            if ($shipment->customer_id) {
                $customer = $shipment->customer;
                if ($customer) {
                    $this->notificationService->notify(
                        $customer,
                        $shipment,
                        'STATUS_UPDATE',
                        "Shipment #{$shipment->shipment_number} Updated",
                        "Your shipment status has changed to {$newStatus}."
                    );
                }
            }

            AuditService::log(
                $actor,
                'STATUS_CHANGE',
                Shipment::class,
                $shipment->id,
                ['status' => $old['status']],
                ['status' => $newStatus]
            );

            return true;
        });
    }

    /**
     * Return a paginated list of shipments scoped to the user's role.
     *
     * - Admin / Operator: see all shipments.
     * - Customer: see only their own.
     *
     * Supported $filters keys:
     *   status, carrier_id, search (shipment_number), is_delayed, date_from, date_to
     */
    public function getShipmentsForUser(
        User $user,
        array $filters = []
    ): LengthAwarePaginator {
        $query = Shipment::with(['customer', 'carrier', 'originLocation', 'destinationLocation']);

        // Role-based scoping
        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        // --- Filters ---

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['carrier_id'])) {
            $query->where('carrier_id', (int) $filters['carrier_id']);
        }

        if (!empty($filters['search'])) {
            $query->where('shipment_number', 'like', '%' . $filters['search'] . '%');
        }

        if (isset($filters['is_delayed']) && $filters['is_delayed'] !== '') {
            $query->where('is_delayed', (bool) $filters['is_delayed']);
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('expected_departure', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('expected_departure', '<=', $filters['date_to']);
        }

        return $query->orderBy('created_at', 'desc')->paginate(15);
    }

    /**
     * Soft-delete a shipment.
     */
    public function deleteShipment(Shipment $shipment): bool
    {
        return (bool) $shipment->delete(); // SoftDeletes trait handles this
    }
}
