<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\ShipmentIndexRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\ScenarioConfig;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ExternalApiService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class ShipmentController extends Controller
{
    public function __construct(
        private readonly ShipmentService    $shipmentService,
        private readonly TrackingService    $trackingService,
        private readonly ExternalApiService $externalApiService,
    ) {}

    /**
     * Display a paginated list of shipments with search, filtering, and sorting.
     */
    public function index(ShipmentIndexRequest $request): View
    {
        $user = $request->user();

        $filters = $request->validated();

        $shipments = $this->shipmentService->getShipmentsForUser($user, $filters);

        $carriers  = Carrier::where('is_active', true)->orderBy('name')->get();
        $locations = Location::where('is_active', true)->orderBy('name')->get();
        $scenarios = ScenarioConfig::where('is_active', true)->orderBy('name')->get();

        return view('shipments.index', compact('shipments', 'carriers', 'locations', 'scenarios', 'filters'));
    }

    /**
     * Show form for creating a new shipment.
     * Authorized for: admin, operator.
     */
    public function create(Request $request): View
    {
        $user = $request->user();
        if ($user->isCustomer()) {
            abort(403, 'Customers cannot create shipments.');
        }

        $customers = User::where('role', 'customer')->orderBy('name')->get();
        $carriers  = Carrier::where('is_active', true)->orderBy('name')->get();
        $locations = Location::where('is_active', true)->orderBy('name')->get();
        $scenarios = ScenarioConfig::where('is_active', true)->orderBy('name')->get();

        return view('shipments.create', compact('customers', 'carriers', 'locations', 'scenarios'));
    }

    /**
     * Store a newly created shipment.
     */
    public function store(StoreShipmentRequest $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->isCustomer()) {
            abort(403, 'Customers cannot create shipments.');
        }

        $validated = $request->validated();
        $shipment = $this->shipmentService->createShipment($validated, $user);

        return redirect()->route('shipments.show', $shipment->id)
            ->with('success', "Pengiriman #{$shipment->shipment_number} berhasil didaftarkan.");
    }

    /**
     * Display shipment details, timeline, live map waypoints, weather, and exceptions.
     */
    public function show(Request $request, int $id): View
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
        ])->findOrFail($id);

        $user = $request->user();

        // Customer access control: can only view own shipment
        if ($user->isCustomer() && $shipment->customer_id !== $user->id) {
            abort(403, 'You do not have permission to view this shipment.');
        }

        // Timeline events
        $timeline = $this->trackingService->getTimeline($shipment);

        // Current location from latest valid tracking event
        $latestEvent = $timeline->last();
        $locationEvent = $timeline->last(fn ($event) => $event->location
            || ($event->latitude !== null && $event->longitude !== null));
        $currentLocation = $locationEvent?->location ?? ($locationEvent ? null : $shipment->originLocation);
        $weatherLat = $locationEvent?->latitude ?? $currentLocation?->latitude;
        $weatherLng = $locationEvent?->longitude ?? $currentLocation?->longitude;

        // Fetch live contextual weather for current location (or origin)
        $weatherData = [
            'available' => false,
            'message'   => 'Coordinates not available for weather query.',
        ];
        if ($weatherLat !== null && $weatherLng !== null) {
            $weatherData = $this->externalApiService->getWeather(
                (float) $weatherLat,
                (float) $weatherLng
            );
        }

        // Map Waypoints Preparation (JSON for Leaflet)
        $mapPoints = [];

        // Origin
        if ($shipment->originLocation?->latitude !== null && $shipment->originLocation?->longitude !== null) {
            $mapPoints[] = [
                'type'        => 'origin',
                'name'        => "Origin: {$shipment->originLocation->name}",
                'city'        => "{$shipment->originLocation->city}, {$shipment->originLocation->country}",
                'lat'         => (float) $shipment->originLocation->latitude,
                'lng'         => (float) $shipment->originLocation->longitude,
                'status'      => 'ORIGIN',
                'timestamp'   => $shipment->expected_departure?->format('d M Y H:i'),
                'description' => "Cargo origin point",
            ];
        }

        // Waypoints from tracking events
        foreach ($timeline as $ev) {
            $lat = $ev->latitude ?? $ev->location?->latitude;
            $lng = $ev->longitude ?? $ev->location?->longitude;
            if ($lat !== null && $lng !== null) {
                $mapPoints[] = [
                    'type'        => 'waypoint',
                    'name'        => $ev->location?->name ?? 'Transit Checkpoint',
                    'city'        => $ev->location ? "{$ev->location->city}, {$ev->location->country}" : 'In Transit',
                    'lat'         => (float) $lat,
                    'lng'         => (float) $lng,
                    'status'      => $ev->status,
                    'timestamp'   => $ev->occurred_at?->format('d M Y H:i'),
                    'description' => $ev->description,
                ];
            }
        }

        // Destination
        if ($shipment->destinationLocation?->latitude !== null && $shipment->destinationLocation?->longitude !== null) {
            $mapPoints[] = [
                'type'        => 'destination',
                'name'        => "Destination: {$shipment->destinationLocation->name}",
                'city'        => "{$shipment->destinationLocation->city}, {$shipment->destinationLocation->country}",
                'lat'         => (float) $shipment->destinationLocation->latitude,
                'lng'         => (float) $shipment->destinationLocation->longitude,
                'status'      => 'DESTINATION',
                'timestamp'   => $shipment->expected_arrival?->format('d M Y H:i'),
                'description' => "Final destination port/hub",
            ];
        }

        $locations = Location::where('is_active', true)->orderBy('name')->get();

        $journey = $timeline->concat($shipment->exceptions)
            ->sortBy(fn ($entry) => ($entry->occurred_at ?? $entry->detected_at)->getTimestamp());

        return view('shipments.show', compact(
            'journey',
            'shipment',
            'timeline',
            'latestEvent',
            'currentLocation',
            'weatherData',
            'mapPoints',
            'locations'
        ));
    }

    /**
     * Show edit form.
     */
    public function edit(Request $request, int $id): View
    {
        $user = $request->user();
        if ($user->isCustomer()) {
            abort(403, 'Customers cannot edit shipments.');
        }

        $shipment  = Shipment::with('items')->findOrFail($id);
        $carriers  = Carrier::where('is_active', true)->orderBy('name')->get();
        $locations = Location::where('is_active', true)->orderBy('name')->get();
        $scenarios = ScenarioConfig::where('is_active', true)->orderBy('name')->get();

        return view('shipments.edit', compact('shipment', 'carriers', 'locations', 'scenarios'));
    }

    /**
     * Update shipment details.
     */
    public function update(UpdateShipmentRequest $request, int $id): RedirectResponse
    {
        $user = $request->user();
        if ($user->isCustomer()) {
            abort(403, 'Customers cannot update shipments.');
        }

        $shipment = Shipment::findOrFail($id);
        try {
            $this->shipmentService->updateShipment($shipment, $request->validated(), $user);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['status' => $e->getMessage()])->withInput();
        }

        return redirect()->route('shipments.show', $shipment->id)
            ->with('success', 'Data pengiriman berhasil diperbarui.');
    }

    /**
     * Advance / Transition status via ShipmentService state machine.
     */
    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();
        if ($user->isCustomer()) {
            abort(403, 'Customers cannot change shipment status.');
        }

        $request->validate([
            'status' => 'required|string|in:CREATED,BOOKED,PICKED_UP,IN_TRANSIT,DELIVERED',
        ]);

        $shipment = Shipment::findOrFail($id);

        try {
            $this->shipmentService->updateStatus($shipment, $request->input('status'), $user);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('shipments.show', $shipment->id)
            ->with('success', "Status pengiriman berhasil diperbarui menjadi {$request->input('status')}.");
    }

    /**
     * Soft delete shipment.
     */
    public function destroy(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();
        if ($user->isCustomer()) {
            abort(403, 'Customers cannot delete shipments.');
        }

        $shipment = Shipment::findOrFail($id);
        $this->shipmentService->deleteShipment($shipment, $user);

        return redirect()->route('shipments.index')
            ->with('success', "Pengiriman #{$shipment->shipment_number} berhasil dihapus.");
    }
}
