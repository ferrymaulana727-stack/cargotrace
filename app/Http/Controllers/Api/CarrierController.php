<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Carrier;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CarrierController extends Controller
{
    /**
     * GET /api/carriers
     * List all active carriers.
     */
    public function index(): JsonResponse
    {
        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'message' => 'Carriers retrieved successfully.',
            'data'    => $carriers,
        ], 200);
    }

    /**
     * POST /api/carriers
     * Create a new carrier.
     * Authorized for: admin.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. Only administrators can create carriers.',
            ], 403);
        }

        $validated = $request->validate([
            'code'          => 'required|string|max:50|unique:carriers,code',
            'name'          => 'required|string|max:255',
            'type'          => 'required|string|in:SHIPPING,AIR,LAND',
            'contact_email' => 'nullable|email|max:255',
            'contact_phone' => 'nullable|string|max:50',
            'website'       => 'nullable|url|max:255',
        ]);

        $carrier = Carrier::create($validated);
        AuditService::log($user, 'CREATE', Carrier::class, $carrier->id, [], $carrier->toArray());

        return response()->json([
            'success' => true,
            'message' => 'Carrier created successfully.',
            'data'    => $carrier,
        ], 201);
    }
}
