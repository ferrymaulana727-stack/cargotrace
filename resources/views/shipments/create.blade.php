<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-bold text-2xl text-slate-800 leading-tight">
                    {{ __('Register New Shipment') }}
                </h2>
                <p class="text-sm text-slate-500 mt-1">Initiate cargo tracking record, select operational scenario rules, and declare item manifests.</p>
            </div>
            <a href="{{ route('shipments.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900 bg-white border border-slate-300 px-3 py-2 rounded-lg transition">
                &larr; Back to Shipments
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <form method="POST" action="{{ route('shipments.store') }}" class="p-6 space-y-6">
                    @csrf

                    <!-- Section 1: Scenario & Stakeholders -->
                    <div>
                        <h3 class="text-sm font-bold uppercase tracking-wider text-indigo-600 pb-2 border-b border-slate-100 flex items-center gap-2">
                            <span>1. Operational Scenario & Stakeholders</span>
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-4">
                            <!-- Scenario Rule -->
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Scenario Rule (Group A, B, C) *</label>
                                <select name="scenario_config_id" required class="w-full text-xs rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="">Select Scenario</option>
                                    @foreach($scenarios as $sc)
                                        <option value="{{ $sc->id }}" @selected(old('scenario_config_id') == $sc->id)>
                                            {{ $sc->code }}: {{ $sc->name }} (Threshold: {{ $sc->delay_threshold_hours }}h)
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('scenario_config_id')" class="mt-1" />
                            </div>

                            <!-- Customer -->
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Customer / Shipper *</label>
                                <select name="customer_id" required class="w-full text-xs rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="">Select Customer</option>
                                    @foreach($customers as $cust)
                                        <option value="{{ $cust->id }}" @selected(old('customer_id') == $cust->id)>
                                            {{ $cust->name }} ({{ $cust->email }})
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('customer_id')" class="mt-1" />
                            </div>

                            <!-- Carrier -->
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Logistics Carrier *</label>
                                <select name="carrier_id" required class="w-full text-xs rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="">Select Carrier</option>
                                    @foreach($carriers as $car)
                                        <option value="{{ $car->id }}" @selected(old('carrier_id') == $car->id)>
                                            {{ $car->name }} ({{ $car->code }} - {{ $car->type }})
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('carrier_id')" class="mt-1" />
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: Route & Schedule -->
                    <div>
                        <h3 class="text-sm font-bold uppercase tracking-wider text-indigo-600 pb-2 border-b border-slate-100 flex items-center gap-2">
                            <span>2. Route & Schedule Milestones</span>
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                            <!-- Origin -->
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Origin Port / Terminal *</label>
                                <select name="origin_location_id" required class="w-full text-xs rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="">Select Origin Location</option>
                                    @foreach($locations as $loc)
                                        <option value="{{ $loc->id }}" @selected(old('origin_location_id') == $loc->id)>
                                            {{ $loc->name }} ({{ $loc->city }}, {{ $loc->country }})
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('origin_location_id')" class="mt-1" />
                            </div>

                            <!-- Destination -->
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Destination Port / Terminal *</label>
                                <select name="destination_location_id" required class="w-full text-xs rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="">Select Destination Location</option>
                                    @foreach($locations as $loc)
                                        <option value="{{ $loc->id }}" @selected(old('destination_location_id') == $loc->id)>
                                            {{ $loc->name }} ({{ $loc->city }}, {{ $loc->country }})
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('destination_location_id')" class="mt-1" />
                            </div>

                            <!-- Departure Date -->
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Expected Departure Date & Time *</label>
                                <input type="datetime-local" name="expected_departure" value="{{ old('expected_departure', now()->format('Y-m-d\TH:i')) }}" required class="w-full text-xs rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500" />
                                <x-input-error :messages="$errors->get('expected_departure')" class="mt-1" />
                            </div>

                            <!-- Arrival Date -->
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Expected Arrival Date & Time *</label>
                                <input type="datetime-local" name="expected_arrival" value="{{ old('expected_arrival', now()->addDays(14)->format('Y-m-d\TH:i')) }}" required class="w-full text-xs rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500" />
                                <x-input-error :messages="$errors->get('expected_arrival')" class="mt-1" />
                            </div>
                        </div>
                    </div>

                    <!-- Section 3: Cargo Specifications -->
                    <div>
                        <h3 class="text-sm font-bold uppercase tracking-wider text-indigo-600 pb-2 border-b border-slate-100 flex items-center gap-2">
                            <span>3. Cargo Specifications</span>
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Cargo Type / Commodity *</label>
                                <input type="text" name="cargo_type" value="{{ old('cargo_type', 'Consumer Electronics') }}" required placeholder="e.g. Garments, Medical Devices" class="w-full text-xs rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500" />
                                <x-input-error :messages="$errors->get('cargo_type')" class="mt-1" />
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Total Weight (kg) *</label>
                                <input type="number" step="0.01" name="weight_kg" value="{{ old('weight_kg', '5000') }}" required class="w-full text-xs rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500" />
                                <x-input-error :messages="$errors->get('weight_kg')" class="mt-1" />
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Volume (CBM)</label>
                                <input type="number" step="0.001" name="volume_cbm" value="{{ old('volume_cbm', '25.0') }}" class="w-full text-xs rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500" />
                                <x-input-error :messages="$errors->get('volume_cbm')" class="mt-1" />
                            </div>
                        </div>
                    </div>

                    <!-- Section 4: Cargo Manifest Items -->
                    <div>
                        <h3 class="text-sm font-bold uppercase tracking-wider text-indigo-600 pb-2 border-b border-slate-100 flex items-center justify-between">
                            <span>4. Cargo Item Manifest</span>
                        </h3>
                        <div class="mt-4 p-4 rounded-lg bg-slate-50 border border-slate-200 space-y-3">
                            <div class="grid grid-cols-1 sm:grid-cols-5 gap-3 text-xs">
                                <div class="sm:col-span-2">
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Item Description *</label>
                                    <input type="text" name="items[0][description]" value="{{ old('items.0.description', 'Industrial Tablets Model X') }}" required class="w-full text-xs rounded-lg border-slate-300" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Quantity *</label>
                                    <input type="number" name="items[0][quantity]" value="{{ old('items.0.quantity', 500) }}" min="1" required class="w-full text-xs rounded-lg border-slate-300" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Weight (kg) *</label>
                                    <input type="number" step="0.01" name="items[0][weight_kg]" value="{{ old('items.0.weight_kg', 2500) }}" required class="w-full text-xs rounded-lg border-slate-300" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">HS Code</label>
                                    <input type="text" name="items[0][hs_code]" value="{{ old('items.0.hs_code', '8471.30.01') }}" class="w-full text-xs rounded-lg border-slate-300" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section 5: Notes -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Special Handling Instructions / Notes</label>
                        <textarea name="notes" rows="3" placeholder="Handling requirements, temperature controls, customs notices..." class="w-full text-xs rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">{{ old('notes') }}</textarea>
                    </div>

                    <div class="pt-4 border-t border-slate-200 flex items-center justify-end gap-3">
                        <a href="{{ route('shipments.index') }}" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:text-slate-800 transition">
                            Cancel
                        </a>
                        <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-lg shadow-sm transition">
                            Create Shipment Record
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
