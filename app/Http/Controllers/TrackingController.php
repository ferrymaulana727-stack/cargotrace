<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTrackingEventRequest;
use App\Models\Shipment;
use App\Services\TrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class TrackingController extends Controller
{
    public function __construct(
        private readonly TrackingService $trackingService
    ) {}

    /**
     * Store a new tracking event on a shipment (Web UI).
     */
    public function store(StoreTrackingEventRequest $request, int $shipmentId): RedirectResponse
    {
        $user = $request->user();
        if ($user->isCustomer()) {
            abort(403, 'Customers cannot add tracking events.');
        }

        $shipment = Shipment::findOrFail($shipmentId);
        $validated = $request->validated();
        if (empty($validated['event_type'])) {
            $validated['event_type'] = $validated['status'];
        }

        try {
            $this->trackingService->addEvent($shipment, $validated, $user);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return redirect()->route('shipments.show', $shipment->id)
            ->with('success', 'Titik pelacakan (tracking checkpoint) berhasil dicatat.');
    }
}
