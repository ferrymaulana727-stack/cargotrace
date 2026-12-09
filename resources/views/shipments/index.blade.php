<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <h2 class="font-bold text-2xl text-slate-800 leading-tight">
                    {{ __('Direktori Pengiriman Kargo') }}
                </h2>
                <p class="text-sm text-slate-500 mt-1">Pencarian multi-kriteria, penomoran halaman server, dan pemantauan keterlambatan waktu-nyata.</p>
            </div>
            @if(Auth::user()->isAdmin() || Auth::user()->isOperator())
                <a href="{{ route('shipments.create') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 shadow-sm transition">
                    <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    + Buat Pengiriman Baru
                </a>
            @endif
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Search & Multi-Filter Card -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5">
                <form method="GET" action="{{ route('shipments.index') }}" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
                        <!-- Search Box -->
                        <div class="lg:col-span-2">
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Cari Nomor / Kargo</label>
                            <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="cth: CT-2026-00001 atau Elektronik..." class="w-full text-xs rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500" />
                        </div>

                        <!-- Status Filter -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Status Pengiriman</label>
                            <select name="status" class="w-full text-xs rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Semua Status</option>
                                @php
                                    $allStatuses = [
                                        'CREATED'    => 'DIBUAT',
                                        'BOOKED'     => 'DIPESAN',
                                        'PICKED_UP'  => 'DIJEMPUT',
                                        'IN_TRANSIT' => 'DALAM PERJALANAN',
                                        'DELIVERED'  => 'TERKIRIM',
                                    ];
                                @endphp
                                @foreach($allStatuses as $stKey => $stLabel)
                                    <option value="{{ $stKey }}" @selected(($filters['status'] ?? '') === $stKey)>{{ $stLabel }} ({{ $stKey }})</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Carrier Filter -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Perusahaan Ekspedisi</label>
                            <select name="carrier_id" class="w-full text-xs rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Semua Ekspedisi</option>
                                @foreach($carriers as $carrier)
                                    <option value="{{ $carrier->id }}" @selected(($filters['carrier_id'] ?? '') == $carrier->id)>{{ $carrier->name }} ({{ $carrier->code }})</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Scenario Config Filter -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Aturan Skenario</label>
                            <select name="scenario_config_id" class="w-full text-xs rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Semua Skenario</option>
                                @foreach($scenarios as $sc)
                                    <option value="{{ $sc->id }}" @selected(($filters['scenario_config_id'] ?? '') == $sc->id)>{{ $sc->code }} (Batas: {{ $sc->delay_threshold_hours }} jam)</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Delay Status -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Status Keterlambatan</label>
                            <select name="is_delayed" class="w-full text-xs rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Semua Kargo</option>
                                <option value="1" @selected(($filters['is_delayed'] ?? '') === '1')>Hanya yang Terlambat</option>
                                <option value="0" @selected(($filters['is_delayed'] ?? '') === '0')>Hanya yang Tepat Waktu</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                        @foreach(['origin_location_id' => 'Asal', 'destination_location_id' => 'Tujuan'] as $field => $label)
                            <label class="text-xs">{{ $label }}
                                <select name="{{ $field }}" class="block w-full rounded-lg border-slate-300 text-xs">
                                    <option value="">Semua lokasi</option>
                                    @foreach($locations as $location)
                                        <option value="{{ $location->id }}" @selected(($filters[$field] ?? '') == $location->id)>{{ $location->name }}</option>
                                    @endforeach
                                </select>
                            </label>
                        @endforeach
                        @foreach(['date_from' => 'Berangkat mulai', 'date_to' => 'Berangkat sampai'] as $field => $label)
                            <label class="text-xs">{{ $label }}
                                <input type="date" name="{{ $field }}" value="{{ $filters[$field] ?? '' }}" class="block w-full rounded-lg border-slate-300 text-xs">
                            </label>
                        @endforeach
                        <label class="text-xs">Urutkan
                            <select name="sort_by" class="block w-full rounded-lg border-slate-300 text-xs">
                                @foreach(['created_at' => 'Waktu dibuat', 'shipment_number' => 'Nomor', 'expected_departure' => 'Keberangkatan', 'expected_arrival' => 'Kedatangan', 'status' => 'Status'] as $value => $label)
                                    <option value="{{ $value }}" @selected(($filters['sort_by'] ?? 'created_at') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="text-xs">Arah
                            <select name="sort_dir" class="block w-full rounded-lg border-slate-300 text-xs">
                                <option value="desc">Menurun</option>
                                <option value="asc" @selected(($filters['sort_dir'] ?? '') === 'asc')>Menaik</option>
                            </select>
                        </label>
                    </div>

                    <div class="flex items-center justify-between pt-3 border-t border-slate-100">
                        <div class="text-xs text-slate-500">
                            Menampilkan <span class="font-bold text-slate-700">{{ $shipments->total() }}</span> total data pengiriman
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('shipments.index') }}" class="px-3 py-1.5 text-xs font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg transition">
                                Reset Filter
                            </a>
                            <button type="submit" class="px-4 py-1.5 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg transition shadow-sm">
                                Terapkan Filter
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Shipments Data Table -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                        <thead class="bg-slate-50 text-slate-600 font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="px-5 py-3.5">No. Pengiriman</th>
                                <th class="px-5 py-3.5">Rute</th>
                                <th class="px-5 py-3.5">Ekspedisi</th>
                                <th class="px-5 py-3.5">Pelanggan</th>
                                <th class="px-5 py-3.5">Rincian Kargo</th>
                                <th class="px-5 py-3.5">Status</th>
                                <th class="px-5 py-3.5">Estimasi & Keterlambatan</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse($shipments as $s)
                                <tr class="hover:bg-slate-50/80 transition">
                                    <td class="px-5 py-4 font-bold text-indigo-600">
                                        <a href="{{ route('shipments.show', $s->id) }}" class="hover:underline flex items-center gap-1">
                                            {{ $s->shipment_number }}
                                        </a>
                                        <span class="inline-block text-[10px] font-semibold text-slate-400 mt-0.5">
                                            {{ $s->scenarioConfig?->code }} (Batas: {{ $s->scenarioConfig?->delay_threshold_hours }}j)
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-slate-700">
                                        <div class="font-semibold text-slate-800">{{ $s->originLocation?->city }} &rarr; {{ $s->destinationLocation?->city }}</div>
                                        <div class="text-[10px] text-slate-400">{{ $s->originLocation?->code }} &bull; {{ $s->destinationLocation?->code }}</div>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-slate-100 text-slate-800">
                                            {{ $s->carrier?->name }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-slate-700">
                                        <div class="font-medium">{{ $s->customer?->name }}</div>
                                        <div class="text-[10px] text-slate-400">{{ $s->customer?->email }}</div>
                                    </td>
                                    <td class="px-5 py-4 text-slate-700">
                                        <div class="font-medium">{{ $s->cargo_type }}</div>
                                        <div class="text-[10px] text-slate-400">{{ number_format($s->weight_kg, 1) }} kg &bull; {{ $s->volume_cbm ?? 0 }} CBM</div>
                                    </td>
                                    <td class="px-5 py-4">
                                        @php
                                            $statusClasses = [
                                                'CREATED'    => 'bg-slate-100 text-slate-700',
                                                'BOOKED'     => 'bg-blue-50 text-blue-700 border border-blue-200',
                                                'PICKED_UP'  => 'bg-cyan-50 text-cyan-700 border border-cyan-200',
                                                'IN_TRANSIT' => 'bg-indigo-50 text-indigo-700 border border-indigo-200',
                                                'DELIVERED'  => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                                            ];
                                            $statusLabels = [
                                                'CREATED'    => 'DIBUAT',
                                                'BOOKED'     => 'DIPESAN',
                                                'PICKED_UP'  => 'DIJEMPUT',
                                                'IN_TRANSIT' => 'DALAM PERJALANAN',
                                                'DELIVERED'  => 'TERKIRIM',
                                            ];
                                        @endphp
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $statusClasses[$s->status] ?? 'bg-slate-100 text-slate-700' }}">
                                            {{ $statusLabels[$s->status] ?? $s->status }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4">
                                        @if($s->is_delayed)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold
                                                @if($s->delay_severity === 'HIGH') bg-rose-100 text-rose-800 border border-rose-300
                                                @elseif($s->delay_severity === 'MEDIUM') bg-amber-100 text-amber-800 border border-amber-300
                                                @else bg-yellow-100 text-yellow-800 border border-yellow-300
                                                @endif">
                                                Terlambat +{{ round($s->delay_duration_minutes / 60, 1) }}j ({{ $s->delay_severity }})
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                Tepat Waktu
                                            </span>
                                        @endif
                                        <div class="text-[10px] text-slate-400 mt-1">
                                            Jadwal: {{ $s->expected_arrival?->format('d M Y') }}
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 text-right">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <a href="{{ route('shipments.show', $s->id) }}" class="px-2.5 py-1 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded transition">
                                                Lihat
                                            </a>
                                            @if(Auth::user()->isAdmin() || Auth::user()->isOperator())
                                                <a href="{{ route('shipments.edit', $s->id) }}" class="px-2.5 py-1 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded transition">
                                                    Edit
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-5 py-12 text-center text-slate-400">
                                        Tidak ditemukan data pengiriman yang sesuai dengan filter yang dipilih.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Server-Side Pagination -->
                @if($shipments->hasPages())
                    <div class="px-5 py-4 border-t border-slate-200 bg-slate-50/50">
                        {{ $shipments->links() }}
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
