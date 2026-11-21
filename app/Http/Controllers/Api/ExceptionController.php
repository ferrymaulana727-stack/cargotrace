<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\UpdateExceptionRequest;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExceptionController extends Controller
{
    public function __construct(
        private readonly ExceptionService $exceptionService
    ) {}

    /**
     * GET /api/shipments/{id}/exceptions
     * List all exceptions for a shipment.
     * Scoped: Customers can only view exceptions for their own shipments.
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
                'message' => 'Forbidden. You do not have permission to view exceptions for this shipment.',
            ], 403);
        }

        $exceptions = $shipment->exceptions()
            ->with('reportedBy:id,name,email,role')
            ->orderBy('detected_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Shipment exceptions retrieved successfully.',
            'data'    => $exceptions,
        ], 200);
    }

    /**
     * POST /api/shipments/{id}/exceptions
     * Report a new exception for a shipment.
     * Authorized for: admin, operator.
     */
    public function store(StoreExceptionRequest $request, int $id): JsonResponse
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
                'message' => 'Forbidden. Customers cannot report exceptions.',
            ], 403);
        }

        $validated = $request->validated();
        if (empty($validated['detected_at'])) {
            $validated['detected_at'] = now();
        }

        $exception = $this->exceptionService->createException($shipment, $validated, $user);

        return response()->json([
            'success' => true,
            'message' => 'Exception reported successfully.',
            'data'    => $exception->load('reportedBy:id,name,email,role'),
        ], 201);
    }

    /**
     * PATCH /api/exceptions/{id}
     * Update or resolve an existing exception.
     * Authorized for: admin, operator.
     */
    public function update(UpdateExceptionRequest $request, int $id): JsonResponse
    {
        $exception = ShipmentException::find($id);

        if (! $exception) {
            return response()->json([
                'success' => false,
                'message' => 'Exception not found.',
            ], 404);
        }

        $user = $request->user();

        if ($user->isCustomer()) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. Customers cannot update exceptions.',
            ], 403);
        }

        $validated = $request->validated();
        $updated = $this->exceptionService->updateException($exception, $validated, $user);

        return response()->json([
            'success' => true,
            'message' => 'Exception updated successfully.',
            'data'    => $updated->load('reportedBy:id,name,email,role'),
        ], 200);
    }
}
