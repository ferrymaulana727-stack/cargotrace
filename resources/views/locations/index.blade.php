<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-bold text-2xl text-slate-800 leading-tight">
                    {{ __('Ports & Locations Directory') }}
                </h2>
                <p class="text-sm text-slate-500 mt-1">Geographic hubs, seaport terminals, airports, and customs stations with GPS coordinates.</p>
            </div>
            @if(Auth::user()->isAdmin())
                <button onclick="document.getElementById('locationModal').classList.remove('hidden')" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-lg shadow-sm">
                    + Add New Location
                </button>
            @endif
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                        <thead class="bg-slate-50 text-slate-600 font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="px-5 py-3.5">Code</th>
                                <th class="px-5 py-3.5">Name</th>
                                <th class="px-5 py-3.5">City / Country</th>
                                <th class="px-5 py-3.5">Hub Type</th>
                                <th class="px-5 py-3.5">Coordinates (Lat / Lng)</th>
                                <th class="px-5 py-3.5">Origins Handled</th>
                                <th class="px-5 py-3.5">Destinations Handled</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse($locations as $loc)
                                <tr>
                                    <td class="px-5 py-3.5 font-bold text-indigo-600 font-mono">{{ $loc->code }}</td>
                                    <td class="px-5 py-3.5 font-semibold text-slate-800">{{ $loc->name }}</td>
                                    <td class="px-5 py-3.5 text-slate-700">
                                        {{ $loc->city }}, {{ $loc->country }} ({{ $loc->country_code }})
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold
                                            @if($loc->type === 'PORT') bg-blue-50 text-blue-700 border border-blue-200
                                            @elseif($loc->type === 'AIRPORT') bg-sky-50 text-sky-700 border border-sky-200
                                            @elseif($loc->type === 'CUSTOMS') bg-purple-50 text-purple-700 border border-purple-200
                                            @else bg-slate-100 text-slate-700
                                            @endif">
                                            {{ $loc->type }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 font-mono text-slate-500 text-[11px]">
                                        @if($loc->latitude && $loc->longitude)
                                            {{ $loc->latitude }}, {{ $loc->longitude }}
                                        @else
                                            <span class="text-slate-400">N/A</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-slate-700 font-medium">
                                        {{ $loc->shipments_as_origin_count }}
                                    </td>
                                    <td class="px-5 py-3.5 text-slate-700 font-medium">
                                        {{ $loc->shipments_as_destination_count }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-5 py-8 text-center text-slate-400">No locations registered.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($locations->hasPages())
                    <div class="px-5 py-4 border-t border-slate-200 bg-slate-50">
                        {{ $locations->links() }}
                    </div>
                @endif
            </div>

        </div>
    </div>

    <!-- Modal: Add Location -->
    @if(Auth::user()->isAdmin())
        <div id="locationModal" class="hidden fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4">
            <div class="bg-white rounded-xl shadow-xl max-w-md w-full p-6 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h4 class="font-bold text-slate-800 text-sm">Register New Location</h4>
                    <button onclick="document.getElementById('locationModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">&times;</button>
                </div>
                <form method="POST" action="{{ route('locations.store') }}" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Location Code *</label>
                        <input type="text" name="code" required placeholder="e.g. ID-SBY, DE-HAM" class="w-full text-xs rounded-lg border-slate-300" />
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Terminal / Port Name *</label>
                        <input type="text" name="name" required placeholder="e.g. Port of Tanjung Perak" class="w-full text-xs rounded-lg border-slate-300" />
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">City *</label>
                            <input type="text" name="city" required placeholder="Surabaya" class="w-full text-xs rounded-lg border-slate-300" />
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Country *</label>
                            <input type="text" name="country" required placeholder="Indonesia" class="w-full text-xs rounded-lg border-slate-300" />
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Country Code (3 letters) *</label>
                            <input type="text" name="country_code" maxlength="3" required placeholder="IDN" class="w-full text-xs rounded-lg border-slate-300 uppercase" />
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Type *</label>
                            <select name="type" required class="w-full text-xs rounded-lg border-slate-300">
                                <option value="PORT">PORT</option>
                                <option value="AIRPORT">AIRPORT</option>
                                <option value="WAREHOUSE">WAREHOUSE</option>
                                <option value="CUSTOMS">CUSTOMS</option>
                                <option value="HUB">HUB</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Latitude (optional)</label>
                            <input type="number" step="0.0000001" name="latitude" placeholder="Auto via geocoding" class="w-full text-xs rounded-lg border-slate-300" />
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Longitude (optional)</label>
                            <input type="number" step="0.0000001" name="longitude" placeholder="Auto via geocoding" class="w-full text-xs rounded-lg border-slate-300" />
                        </div>
                    </div>
                    <p class="text-[10px] text-slate-400">If coordinates are omitted, system automatically attempts geocoding via OpenStreetMap Nominatim API.</p>
                    <div class="pt-2 flex justify-end gap-2">
                        <button type="button" onclick="document.getElementById('locationModal').classList.add('hidden')" class="px-3 py-1.5 rounded-lg text-slate-600 bg-slate-100 font-semibold">Cancel</button>
                        <button type="submit" class="px-4 py-1.5 rounded-lg text-white bg-indigo-600 font-bold hover:bg-indigo-700">Save Location</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</x-app-layout>
