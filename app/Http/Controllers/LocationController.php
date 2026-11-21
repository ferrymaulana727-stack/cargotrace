<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Services\AuditService;
use App\Services\ExternalApiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function __construct(
        private readonly ExternalApiService $externalApiService
    ) {}

    public function index(): View
    {
        $locations = Location::withCount(['shipmentsAsOrigin', 'shipmentsAsDestination'])
            ->orderBy('country')
            ->orderBy('name')
            ->paginate(15);

        return view('locations.index', compact('locations'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user->isAdmin()) {
            abort(403, 'Only administrators can create locations.');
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

        // Auto-geocode via Nominatim if lat/lng are empty!
        if (empty($validated['latitude']) || empty($validated['longitude'])) {
            $geo = $this->externalApiService->geocode("{$validated['city']}, {$validated['country']}");
            if ($geo['available']) {
                $validated['latitude']  = $geo['latitude'];
                $validated['longitude'] = $geo['longitude'];
            }
        }

        $location = Location::create($validated);
        AuditService::log($user, 'CREATE', Location::class, $location->id, [], $location->toArray());

        return back()->with('success', "Location {$location->name} created successfully.");
    }
}
