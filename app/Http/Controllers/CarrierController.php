<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CarrierController extends Controller
{
    public function index(): View
    {
        $carriers = Carrier::withCount('shipments')->orderBy('name')->paginate(15);
        return view('carriers.index', compact('carriers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user->isAdmin()) {
            abort(403, 'Only administrators can create carriers.');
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

        return back()->with('success', "Ekspedisi {$carrier->name} berhasil ditambahkan.");
    }
}
