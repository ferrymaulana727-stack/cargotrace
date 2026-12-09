<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTrackingEventRequest;
use App\Models\Shipment;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class TrackingController extends Controller
{
    public function __construct(
        private readonly TrackingService $trackingService
    ) {}

    /**
     * GET /api/shipments/{id}/tracking
     * Get the timeline of tracking events for a shipment.
     * Customers can only view tracking for their own shipments.
     */
    public function index(Request $request, int $id): JsonResponse
    {
        $shipment = Shipment::find($id);

        if (! $shipment) {
            return response()->json([
                'success' => false,
                'message' => 'Shipment not found.',
            ], 404);
        }

        $user = $request->user();

        if ($user->isCustomer() && $shipment->customer_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. You do not have permission to view tracking for this shipment.',
            ], 403);
        }

        $timeline = $this->trackingService->getTimeline($shipment);

        return response()->json([
            'success' => true,
            'message' => 'Tracking events retrieved successfully.',
            'data'    => [
                'shipment_number'  => $shipment->shipment_number,
                'current_status'   => $shipment->status,
                'events_count'     => $timeline->count(),
                'events'           => $timeline,
            ],
        ], 200);
    }

    /**
     * POST /api/shipments/{id}/tracking
     * Add a tracking event to a shipment.
     * Authorized for: admin, operator.
     */
    public function store(StoreTrackingEventRequest $request, int $id): JsonResponse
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
                'message' => 'Forbidden. Customers cannot add tracking events.',
            ], 403);
        }

        $validated = $request->validated();
        if (empty($validated['event_type'])) {
            $validated['event_type'] = $validated['status'];
        }

        try {
            $event = $this->trackingService->addEvent($shipment, $validated, $user);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Tracking event added successfully.',
            'data'    => $event->load(['location', 'createdBy:id,name']),
        ], 201);
    }
}
