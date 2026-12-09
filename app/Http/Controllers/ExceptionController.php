<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\UpdateExceptionRequest;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExceptionController extends Controller
{
    public function __construct(
        private readonly ExceptionService $exceptionService
    ) {}

    /**
     * List all exceptions across shipments (Operational view).
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $query = ShipmentException::whereHas('shipment')->with(['shipment.carrier', 'shipment.customer', 'reportedBy'])
            ->orderBy('detected_at', 'desc');

        if ($user->isCustomer()) {
            $query->whereHas('shipment', fn ($q) => $q->where('customer_id', $user->id));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('severity')) {
            $query->where('severity', $request->input('severity'));
        }

        if ($request->filled('exception_type')) {
            $query->where('exception_type', $request->input('exception_type'));
        }

        $exceptions = $query->paginate(15)->withQueryString();

        return view('exceptions.index', compact('exceptions'));
    }

    /**
     * Store a new exception for a shipment.
     */
    public function store(StoreExceptionRequest $request, int $shipmentId): RedirectResponse
    {
        $user = $request->user();
        if ($user->isCustomer()) {
            abort(403, 'Customers cannot report exceptions.');
        }

        $shipment = Shipment::findOrFail($shipmentId);
        $validated = $request->validated();
        if (empty($validated['detected_at'])) {
            $validated['detected_at'] = now();
        }

        $this->exceptionService->createException($shipment, $validated, $user);

        return redirect()->route('shipments.show', $shipment->id)
            ->with('success', 'Kendala pengiriman berhasil dilaporkan.');
    }

    /**
     * Update/Resolve an exception.
     */
    public function update(UpdateExceptionRequest $request, int $id): RedirectResponse
    {
        $user = $request->user();
        if ($user->isCustomer()) {
            abort(403, 'Customers cannot update exceptions.');
        }

        $exception = ShipmentException::whereHas('shipment')->findOrFail($id);
        $validated = $request->validated();

        $this->exceptionService->updateException($exception, $validated, $user);

        return redirect()->route('shipments.show', $exception->shipment_id)
            ->with('success', 'Status kendala pengiriman berhasil diperbarui.');
    }
}
