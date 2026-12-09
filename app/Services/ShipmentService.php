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

            $this->etaService->updateShipmentDelayStatus($shipment);

            AuditService::log(
                $operator,
                'CREATE',
                Shipment::class,
                $shipment->id,
                [],
                $shipment->load('items')->toArray()
            );

            return $shipment;
        }, 3);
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
        return DB::transaction(function () use ($shipment, $newStatus, $actor): bool {
            $shipment = Shipment::query()->lockForUpdate()->findOrFail($shipment->id);
            if (!$shipment->canTransitionTo($newStatus)) {
                $allowed = implode(', ', Shipment::STATUS_FLOW[$shipment->status] ?? []);
                throw new InvalidArgumentException(
                    "Cannot transition shipment from '{$shipment->status}' to '{$newStatus}'. Allowed: [{$allowed}]."
                );
            }
            $old = $shipment->toArray();

            $shipment->update([
                'status' => $newStatus,
                'actual_arrival' => $newStatus === 'DELIVERED' ? now() : $shipment->actual_arrival,
            ]);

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
        $query = Shipment::with(['customer', 'carrier', 'originLocation', 'destinationLocation', 'scenarioConfig']);

        // Role-based scoping
        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        // --- Filters ---

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        foreach (['carrier_id', 'scenario_config_id', 'origin_location_id', 'destination_location_id'] as $column) {
            if (!empty($filters[$column])) {
                $query->where($column, (int) $filters[$column]);
            }
        }

        if (!empty($filters['search'])) {
            $term = '%' . $filters['search'] . '%';
            $query->where(fn ($search) => $search->where('shipment_number', 'like', $term)
                ->orWhere('cargo_type', 'like', $term));
        }

        if (isset($filters['is_delayed']) && $filters['is_delayed'] !== '') {
            $query->where('is_delayed', filter_var($filters['is_delayed'], FILTER_VALIDATE_BOOLEAN));
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('expected_departure', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('expected_departure', '<=', $filters['date_to']);
        }

        $allowedSorts = ['created_at', 'shipment_number', 'expected_departure', 'expected_arrival', 'status'];
        $sort = in_array($filters['sort_by'] ?? null, $allowedSorts, true) ? $filters['sort_by'] : 'created_at';
        $direction = ($filters['sort_dir'] ?? null) === 'asc' ? 'asc' : 'desc';
        $perPage = max(1, min(100, (int) ($filters['per_page'] ?? 15)));

        return $query->orderBy($sort, $direction)->orderBy('id', $direction)->paginate($perPage)->withQueryString();
    }

    public function updateShipment(Shipment $shipment, array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($shipment, $data, $actor): Shipment {
            $shipment = Shipment::query()->lockForUpdate()->findOrFail($shipment->id);
            $status = $data['status'] ?? $shipment->status;
            unset($data['status']);

            $final = array_replace($shipment->getAttributes(), $data);
            if ((int) $final['origin_location_id'] === (int) $final['destination_location_id']) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'destination_location_id' => 'Destination location must differ from origin location.',
                ]);
            }

            if (\Carbon\Carbon::parse($final['expected_arrival'])->lte(\Carbon\Carbon::parse($final['expected_departure']))) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'expected_arrival' => 'Expected arrival must be after expected departure.',
                ]);
            }

            $before = $shipment->toArray();
            $shipment->update($data);
            if ($status !== $shipment->status) {
                $this->updateStatus($shipment, $status, $actor);
                $shipment->refresh();
            } else {
                $this->etaService->updateShipmentDelayStatus($shipment);
            }

            AuditService::log($actor, 'UPDATE', Shipment::class, $shipment->id, $before, $shipment->toArray());

            return $shipment;
        });
    }

    /**
     * Soft-delete a shipment.
     */
    public function deleteShipment(Shipment $shipment, User $actor): void
    {
        DB::transaction(function () use ($shipment, $actor): void {
            $record = Shipment::query()->lockForUpdate()->findOrFail($shipment->id);
            AuditService::log($actor, 'DELETE', Shipment::class, $record->id, $record->toArray());
            $record->delete();
        });
    }
}
