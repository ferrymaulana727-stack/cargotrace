<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    /**
     * GET /api/locations
     * List all active locations.
     */
    public function index(): JsonResponse
    {
        $locations = Location::where('is_active', true)->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'message' => 'Locations retrieved successfully.',
            'data'    => $locations,
        ], 200);
    }

    /**
     * POST /api/locations
     * Create a new location.
     * Authorized for: admin.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. Only administrators can create locations.',
            ], 403);
        }

        $validated = $request->validate([
            'code'         => 'required|string|max:20|unique:locations,code',
            'name'         => 'required|string|max:255',
            'city'         => 'required|string|max:100',
            'country'      => 'required|string|max:100',
            'country_code' => 'required|string|size:3',
            'latitude'     => 'nullable|numeric|between:-90,90',
            'longitude'    => 'nullable|numeric|between:-180,180',
            'type'         => 'required|string|in:PORT,AIRPORT,WAREHOUSE,CUSTOMS,HUB',
        ]);

        $location = Location::create($validated);
        AuditService::log($user, 'CREATE', Location::class, $location->id, [], $location->toArray());

        return response()->json([
            'success' => true,
            'message' => 'Location created successfully.',
            'data'    => $location,
        ], 201);
    }
}
