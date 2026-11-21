<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Models\Shipment;
use App\Services\AuditService;
use App\Services\ShipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class ShipmentController extends Controller
{
    public function __construct(
        private readonly ShipmentService $shipmentService
    ) {}

    /**
     * GET /api/shipments
     * List shipments with server-side pagination, search, and filtering.
     * Role-scoped: Customer sees only their own; Admin & Operator see all.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $filters = $request->only([
            'status',
            'carrier_id',
            'origin_location_id',
            'destination_location_id',
            'is_delayed',
            'search',
            'date_from',
            'date_to',
            'sort_by',
            'sort_dir',
            'per_page',
        ]);

        $shipments = $this->shipmentService->getShipmentsForUser($user, $filters);

        return response()->json([
            'success' => true,
            'message' => 'Shipments retrieved successfully.',
            'data'    => $shipments->items(),
            'meta'    => [
                'current_page' => $shipments->currentPage(),
                'last_page'    => $shipments->lastPage(),
                'per_page'     => $shipments->perPage(),
                'total'        => $shipments->total(),
            ],
        ], 200);
    }

    /**
     * POST /api/shipments
     * Create a new shipment.
     * Authorized for: admin, operator.
     */
    public function store(StoreShipmentRequest $request): JsonResponse
    {
        $user = $request->user();

        if ($user->isCustomer()) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. Customers cannot create shipments.',
            ], 403);
        }

        $validated = $request->validated();
        $shipment = $this->shipmentService->createShipment($validated, $user);

        return response()->json([
            'success' => true,
            'message' => 'Shipment created successfully.',
            'data'    => $shipment->load(['customer', 'carrier', 'originLocation', 'destinationLocation', 'items']),
        ], 201);
    }

    /**
     * GET /api/shipments/{id}
     * Get shipment details.
     * Authorization checked: Customer can only view their own.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $shipment = Shipment::with([
            'scenarioConfig',
            'customer',
            'carrier',
            'originLocation',
            'destinationLocation',
            'items',
            'trackingEvents.location',
            'trackingEvents.createdBy',
            'exceptions.reportedBy',
        ])->find($id);

        if (! $shipment) {
            return response()->json([
                'success' => false,
                'message' => 'Shipment not found.',
            ], 404);
        }

        $user = $request->user();

        // Customer cannot access other customers' shipments
        if ($user->isCustomer() && $shipment->customer_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. You do not have permission to view this shipment.',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'message' => 'Shipment details retrieved successfully.',
            'data'    => $shipment,
        ], 200);
    }

    /**
     * PUT/PATCH /api/shipments/{id}
     * Update shipment details or transition status.
     * Authorized for: admin, operator.
     */
    public function update(UpdateShipmentRequest $request, int $id): JsonResponse
    {
        $shipment = Shipment::find($id);

        if (! $shipment) {
            return response()->json([
                'success' => false,
                'message' => 'Shipment not found.',
            ], 404);
        }

        $user = $request->user();

        if ($user->isCustomer()) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. Customers cannot update shipments.',
            ], 403);
        }

        $validated = $request->validated();

        // If status update is requested
        if ($request->has('status') && $request->input('status') !== $shipment->status) {
            try {
                $this->shipmentService->updateStatus($shipment, $request->input('status'), $user);
            } catch (InvalidArgumentException $e) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }
        }

        $oldData = $shipment->toArray();
        $shipment->update($validated);

        AuditService::log(
            $user,
            'UPDATE',
            Shipment::class,
            $shipment->id,
            $oldData,
            $shipment->toArray()
        );

        return response()->json([
            'success' => true,
            'message' => 'Shipment updated successfully.',
            'data'    => $shipment->fresh(['customer', 'carrier', 'originLocation', 'destinationLocation', 'items']),
        ], 200);
    }

    /**
     * DELETE /api/shipments/{id}
     * Soft delete a shipment.
     * Authorized for: admin, operator.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $shipment = Shipment::find($id);

        if (! $shipment) {
            return response()->json([
                'success' => false,
                'message' => 'Shipment not found.',
            ], 404);
        }

        $user = $request->user();

        if ($user->isCustomer()) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. Customers cannot delete shipments.',
            ], 403);
        }

        AuditService::log($user, 'DELETE', Shipment::class, $shipment->id, $shipment->toArray(), []);
        $shipment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Shipment deleted successfully.',
        ], 200);
    }
}
