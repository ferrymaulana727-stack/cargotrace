<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <h2 class="font-bold text-2xl text-slate-800 leading-tight">
                        Pengiriman #{{ $shipment->shipment_number }}
                    </h2>
                    @php
                        $statusClasses = [
                            'CREATED'    => 'bg-slate-100 text-slate-800 border border-slate-300',
                            'BOOKED'     => 'bg-blue-100 text-blue-800 border border-blue-300',
                            'PICKED_UP'  => 'bg-cyan-100 text-cyan-800 border border-cyan-300',
                            'IN_TRANSIT' => 'bg-indigo-100 text-indigo-800 border border-indigo-300',
                            'DELIVERED'  => 'bg-emerald-100 text-emerald-800 border border-emerald-300',
                        ];
                        $statusLabels = [
                            'CREATED'    => 'DIBUAT',
                            'BOOKED'     => 'DIPESAN',
                            'PICKED_UP'  => 'DIJEMPUT',
                            'IN_TRANSIT' => 'DALAM PERJALANAN',
                            'DELIVERED'  => 'TERKIRIM',
                        ];
                    @endphp
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $statusClasses[$shipment->status] ?? 'bg-slate-100 text-slate-800' }}">
                        {{ $statusLabels[$shipment->status] ?? $shipment->status }}
                    </span>
                    @if($shipment->is_delayed)
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-rose-100 text-rose-800 border border-rose-300">
                            TERLAMBAT +{{ round($shipment->delay_duration_minutes / 60, 1) }}j ({{ $shipment->delay_severity }})
                        </span>
                    @endif
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    Aturan Skenario: <strong class="text-slate-700">{{ $shipment->scenarioConfig?->code }}</strong> (Batas SLA: {{ $shipment->scenarioConfig?->delay_threshold_hours }} jam) &bull; Ekspedisi: <strong class="text-slate-700">{{ $shipment->carrier?->name }}</strong>
                </p>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('shipments.index') }}" class="px-3 py-1.5 text-xs font-semibold text-slate-600 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 transition">
                    &larr; Daftar Pengiriman
                </a>

                @if(Auth::user()->isAdmin() || Auth::user()->isOperator())
                    <a href="{{ route('shipments.edit', $shipment->id) }}" class="px-3 py-1.5 text-xs font-semibold text-indigo-600 bg-indigo-50 border border-indigo-200 rounded-lg hover:bg-indigo-100 transition">
                        Edit Data
                    </a>

                    <!-- Status Advance Dropdown / Form -->
                    @php
                        $nextAllowed = \App\Models\Shipment::STATUS_FLOW[$shipment->status] ?? [];
                    @endphp
                    @if(!empty($nextAllowed))
                        @foreach($nextAllowed as $nextStatus)
                            <form method="POST" action="{{ route('shipments.status', $shipment->id) }}" class="inline" onsubmit="return confirm('Lanjutkan status pengiriman ke {{ $statusLabels[$nextStatus] ?? $nextStatus }}?');">
                                @csrf
                                <input type="hidden" name="status" value="{{ $nextStatus }}">
                                <button type="submit" class="px-3.5 py-1.5 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-sm transition">
                                    Lanjut ke {{ $statusLabels[$nextStatus] ?? $nextStatus }} &rarr;
                                </button>
                            </form>
                        @endforeach
                    @endif
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- 1. Visual Lifecycle Progress Bar -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-4">Perkembangan Siklus Hidup Pengiriman</h3>
                @php
                    $stages = ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'];
                    $stageNames = [
                        'CREATED'    => 'DIBUAT',
                        'BOOKED'     => 'DIPESAN',
                        'PICKED_UP'  => 'DIJEMPUT',
                        'IN_TRANSIT' => 'DALAM PERJALANAN',
                        'DELIVERED'  => 'TERKIRIM',
                    ];
                    $currentIndex = array_search($shipment->status, $stages);
                    if ($currentIndex === false) $currentIndex = 0;
                @endphp
                <div class="relative flex items-center justify-between">
                    <div class="absolute left-0 top-1/2 -translate-y-1/2 w-full h-1 bg-slate-200 -z-0"></div>
                    <div class="absolute left-0 top-1/2 -translate-y-1/2 h-1 bg-indigo-600 transition-all -z-0" style="width: {{ ($currentIndex / (count($stages) - 1)) * 100 }}%"></div>

                    @foreach($stages as $idx => $stage)
                        <div class="flex flex-col items-center z-10">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs transition
                                @if($idx <= $currentIndex) bg-indigo-600 text-white shadow-md ring-4 ring-indigo-50
                                @else bg-white border-2 border-slate-300 text-slate-400
                                @endif">
                                @if($idx < $currentIndex)
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                @else
                                    {{ $idx + 1 }}
                                @endif
                            </div>
                            <span class="text-[11px] font-bold mt-2
                                @if($idx === $currentIndex) text-indigo-700
                                @elseif($idx < $currentIndex) text-slate-700
                                @else text-slate-400
                                @endif">
                                {{ $stageNames[$stage] ?? $stage }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Delay Alert Banner (if delayed) -->
            @if($shipment->is_delayed)
                <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 flex items-start gap-3">
                    <svg class="w-5 h-5 text-rose-600 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <div>
                        <h4 class="text-sm font-bold text-rose-800">Peringatan Keterlambatan Operasional — Tingkat Keparahan: {{ $shipment->delay_severity }}</h4>
                        <p class="text-xs text-rose-700 mt-0.5">{{ $shipment->delay_reason ?? 'Estimasi waktu tiba kargo melebihi ambang batas jadwal yang ditentukan.' }}</p>
                        <p class="text-xs text-rose-600 mt-1 font-medium">
                            @if($shipment->exceedsScenarioThreshold()) <strong>Ambang skenario terlampaui.</strong> @endif
                            Jadwal Tiba: {{ $shipment->expected_arrival?->format('d M Y H:i') }} &bull; Estimasi Tiba: {{ $shipment->estimated_arrival?->format('d M Y H:i') }} &bull; Durasi Keterlambatan: {{ round($shipment->delay_duration_minutes / 60, 1) }} jam.
                        </p>
                    </div>
                </div>
            @endif

            <!-- 2. Interactive Map (Leaflet.js & OpenStreetMap) & Live Weather Context -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Map Container (2 cols) -->
                <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                    <div class="p-4 border-b border-slate-200 flex items-center justify-between">
                        <div>
                            <h3 class="font-bold text-slate-800 text-sm">Peta Interaktif Rute & Titik Singgah (Waypoints)</h3>
                            <p class="text-xs text-slate-500">Titik asal, checkpoint transit, dan tujuan divisualisasikan melalui Leaflet.js dan OpenStreetMap.</p>
                        </div>
                        <span class="text-xs font-semibold px-2 py-0.5 rounded bg-slate-100 text-slate-600">
                            {{ count($mapPoints) }} Titik Singgah
                        </span>
                    </div>
                    <div id="map" class="w-full h-80 z-0"></div>
                </div>

                <!-- Live Weather & Route Context Card (1 col) -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                            <h3 class="font-bold text-slate-800 text-sm">Konteks Cuaca Waktu-Nyata</h3>
                            <span class="text-[10px] uppercase font-bold text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded">API Eksternal</span>
                        </div>

                        <!-- Location under observation -->
                        <div class="mt-3">
                            <p class="text-xs text-slate-400">Lokasi / Checkpoint Terkini:</p>
                            <p class="text-sm font-bold text-slate-800 mt-0.5">{{ $currentLocation?->name ?? ($weatherLat !== null && $weatherLng !== null ? "$weatherLat, $weatherLng" : 'Lokasi belum tersedia') }}</p>
                            <p class="text-xs text-slate-500">{{ $currentLocation?->city }}, {{ $currentLocation?->country }}</p>
                        </div>

                        <!-- Weather Info via Open-Meteo -->
                        <div class="mt-4 p-4 rounded-xl bg-slate-50 border border-slate-200">
                            @if($weatherData['available'])
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="text-3xl font-black text-slate-800">{{ $weatherData['temperature'] }}{{ $weatherData['unit'] }}</p>
                                        <p class="text-xs font-semibold text-indigo-600 mt-1">{{ $weatherData['condition'] }}</p>
                                    </div>
                                    <div class="w-12 h-12 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center">
                                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z" />
                                        </svg>
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-2 mt-4 pt-3 border-t border-slate-200 text-xs">
                                    <div>
                                        <span class="text-slate-400">Kelembapan:</span>
                                        <span class="font-bold text-slate-700 ml-1">{{ $weatherData['humidity'] }}%</span>
                                    </div>
                                    <div>
                                        <span class="text-slate-400">Kecepatan Angin:</span>
                                        <span class="font-bold text-slate-700 ml-1">{{ $weatherData['wind_speed'] }} {{ $weatherData['wind_unit'] }}</span>
                                    </div>
                                </div>
                            @else
                                <div class="text-xs text-slate-500 py-2">
                                    <p class="font-semibold text-slate-700">{{ $weatherData['message'] ?? 'Data cuaca waktu-nyata tidak tersedia' }}</p>
                                    <p class="text-[10px] text-slate-400 mt-1">Mode cadangan aktif. Respons API ditangani secara aman via Laravel HTTP client.</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    <p class="text-[10px] text-slate-400 mt-4 pt-2 border-t border-slate-100">
                        Sumber: {{ $weatherData['source'] ?? 'Open-Meteo' }}. Ditampilkan sebagai konteks situasional operasional sesuai persyaratan PPT UAS.
                    </p>
                </div>
            </div>

            <!-- 3. Tracking Timeline & Exception Management -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- Chronological Tracking Timeline (2 cols) -->
                <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                    <div class="flex items-center justify-between pb-4 border-b border-slate-200 mb-6">
                        <div>
                            <h3 class="font-bold text-slate-900 text-base">Linimasa Perjalanan Kronologis</h3>
                            <p class="text-xs text-slate-500">Catatan histori peristiwa perjalanan kargo yang tidak dapat diubah (immutable log).</p>
                        </div>
                        @if(Auth::user()->isAdmin() || Auth::user()->isOperator())
                            <button onclick="document.getElementById('trackingModal').classList.remove('hidden')" class="px-3 py-1.5 text-xs font-bold text-indigo-600 bg-indigo-50 border border-indigo-200 rounded-lg hover:bg-indigo-100 transition">
                                + Catat Checkpoint Pelacakan
                            </button>
                        @endif
                    </div>

                    <!-- Timeline List -->
                    <div class="relative pl-6 space-y-6 before:absolute before:left-2 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200">
                        @forelse($journey as $event)
                            @if($event instanceof \App\Models\ShipmentException)
                                <div class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-xs text-rose-900">
                                    <strong>Kendala · {{ $event->exception_type }} · {{ $event->status }}</strong>
                                    <p>{{ $event->detected_at->format('d M Y, H:i') }} UTC · {{ $event->description }}</p>
                                </div>
                                @continue
                            @endif
                            <div class="relative">
                                <!-- Marker Dot -->
                                <div class="absolute -left-[27px] top-1 w-4 h-4 rounded-full border-2 border-white
                                    @if($event->status === 'DELIVERED') bg-emerald-500 ring-2 ring-emerald-200
                                    @elseif($event->event_type === 'CUSTOMS_HOLD' || $event->status === 'EXCEPTION') bg-rose-500 ring-2 ring-rose-200
                                    @else bg-indigo-600 ring-2 ring-indigo-200
                                    @endif">
                                </div>

                                <div class="bg-slate-50 rounded-lg p-3.5 border border-slate-200 hover:border-slate-300 transition">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                                        <div class="flex items-center gap-2">
                                            <span class="font-bold text-xs text-slate-800">{{ $event->event_type }}</span>
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-200 text-slate-700">
                                                {{ $statusLabels[$event->status] ?? $event->status }}
                                            </span>
                                        </div>
                                        <span class="text-[11px] text-slate-500 font-medium">
                                            {{ $event->occurred_at?->format('d M Y, H:i') }} UTC
                                        </span>
                                    </div>

                                    <p class="text-xs text-slate-600 mt-2">{{ $event->description }}</p>

                                    <div class="mt-2 pt-2 border-t border-slate-200/60 flex items-center justify-between text-[11px] text-slate-400">
                                        <span>
                                            📍 {{ $event->location?->name ?? 'Titik Koordinat Waypoint' }}
                                            @if($event->latitude !== null && $event->longitude !== null)
                                                ({{ $event->latitude }}, {{ $event->longitude }})
                                            @endif
                                        </span>
                                        <span>Dicatat oleh: {{ $event->createdBy?->name ?? 'Sistem' }}</span>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400 py-4">Belum ada peristiwa pelacakan yang tercatat.</p>
                        @endforelse
                    </div>
                </div>

                <!-- Exception Management Card (1 col) -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between pb-3 border-b border-slate-200 mb-4">
                            <div>
                                <h3 class="font-bold text-slate-900 text-sm">Kendala & Gangguan (Exceptions)</h3>
                                <p class="text-[11px] text-slate-500">Bea cukai, cuaca, kerusakan, atau dokumen.</p>
                            </div>
                            @if(Auth::user()->isAdmin() || Auth::user()->isOperator())
                                <button onclick="document.getElementById('exceptionModal').classList.remove('hidden')" class="px-2.5 py-1 text-xs font-bold text-rose-600 bg-rose-50 border border-rose-200 rounded-lg hover:bg-rose-100 transition">
                                    + Laporkan Kendala
                                </button>
                            @endif
                        </div>

                        <div class="space-y-3">
                            @forelse($shipment->exceptions as $ex)
                                <div class="p-3 rounded-lg border text-xs
                                    @if($ex->status === 'OPEN') bg-rose-50/60 border-rose-200
                                    @elseif($ex->status === 'INVESTIGATING') bg-amber-50/60 border-amber-200
                                    @else bg-emerald-50/60 border-emerald-200
                                    @endif">
                                    <div class="flex items-center justify-between">
                                        <span class="font-bold text-slate-800">{{ $ex->exception_type }}</span>
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-extrabold
                                            @if($ex->severity === 'HIGH') bg-rose-200 text-rose-900
                                            @elseif($ex->severity === 'MEDIUM') bg-amber-200 text-amber-900
                                            @else bg-slate-200 text-slate-800
                                            @endif">
                                            {{ $ex->severity }}
                                        </span>
                                    </div>

                                    <p class="text-xs text-slate-700 mt-1.5">{{ $ex->description }}</p>

                                    @if($ex->resolution_notes)
                                        <div class="mt-2 p-2 rounded bg-white/80 border border-slate-200 text-[11px] text-emerald-800">
                                            <strong>Solusi Penanganan:</strong> {{ $ex->resolution_notes }}
                                        </div>
                                    @endif

                                    <div class="mt-2 pt-2 border-t border-slate-200/60 flex items-center justify-between text-[10px] text-slate-400">
                                        <span>Status: <strong class="text-slate-700">{{ $ex->status }}</strong></span>
                                        @if(($ex->status !== 'RESOLVED') && (Auth::user()->isAdmin() || Auth::user()->isOperator()))
                                            @if($ex->status === 'OPEN')
                                                <form method="POST" action="{{ route('exceptions.update', $ex->id) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="status" value="INVESTIGATING">
                                                    <button type="submit" class="font-bold text-amber-700 hover:underline">Mulai investigasi</button>
                                                </form>
                                            @endif
                                            <form method="POST" action="{{ route('exceptions.update', $ex->id) }}" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="RESOLVED">
                                                <input type="hidden" name="resolution_notes" value="Diselesaikan oleh operator melalui dasbor.">
                                                <button type="submit" class="text-indigo-600 hover:underline font-bold">
                                                    Tandai Selesai &check;
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-8 text-slate-400 text-xs">
                                    Tidak ada kendala aktif. Kargo bergerak lancar sesuai jadwal.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

            </div>

            <!-- 4. Declared Cargo Manifest Items Table -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="p-5 border-b border-slate-200">
                    <h3 class="font-bold text-slate-900 text-base">Manifes Kargo & Rincian Barang</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Daftar barang fisik yang terdaftar dalam manifes pengiriman kargo ini.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                        <thead class="bg-slate-50 text-slate-600 font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="px-5 py-3">Nama / Deskripsi Barang</th>
                                <th class="px-5 py-3">Kuantitas</th>
                                <th class="px-5 py-3">Berat (kg)</th>
                                <th class="px-5 py-3">Kode HS</th>
                                <th class="px-5 py-3">Nilai Deklarasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse($shipment->items as $item)
                                <tr>
                                    <td class="px-5 py-3.5 font-bold text-slate-800">{{ $item->item_name }}</td>
                                    <td class="px-5 py-3.5 text-slate-700">{{ number_format($item->quantity) }} unit</td>
                                    <td class="px-5 py-3.5 text-slate-700">{{ number_format($item->weight_kg, 2) }} kg</td>
                                    <td class="px-5 py-3.5 text-slate-500 font-mono">{{ $item->hs_code ?? 'N/A' }}</td>
                                    <td class="px-5 py-3.5 text-slate-700">{{ $item->declared_value ? $item->currency . ' ' . number_format($item->declared_value, 2) : 'N/A' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-4 text-center text-slate-400">Tidak ada rincian barang manifes yang tercatat.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

    <!-- Modal: Add Tracking Event -->
    @if(Auth::user()->isAdmin() || Auth::user()->isOperator())
        <div id="trackingModal" class="hidden fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4">
            <div class="bg-white rounded-xl shadow-xl max-w-md w-full p-6 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h4 class="font-bold text-slate-800 text-sm">Tambah Checkpoint Pelacakan</h4>
                    <button onclick="document.getElementById('trackingModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">&times;</button>
                </div>
                <form method="POST" action="{{ route('tracking.store', $shipment->id) }}" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Jenis Checkpoint (Event Type) *</label>
                        <input type="text" name="event_type" required placeholder="cth: PEMERIKSAAN_BEA_CUKAI, BERANGKAT_DARI_PELABUHAN" class="w-full text-xs rounded-lg border-slate-300" />
                    </div>
                    <div>
                        <p class="font-semibold text-slate-700">Status checkpoint</p>
                        <p>{{ $statusLabels[$shipment->status] ?? $shipment->status }}</p>
                        <input type="hidden" name="status" value="{{ $shipment->status }}">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Lokasi Singgah / Pelabuhan</label>
                        <select name="location_id" class="w-full text-xs rounded-lg border-slate-300">
                            <option value="">Hanya Koordinat Waypoint / Di Laut Lepas</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}">{{ $loc->name }} ({{ $loc->city }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Latitude</label>
                            <input type="number" step="0.0000001" name="latitude" placeholder="-6.1044" class="w-full text-xs rounded-lg border-slate-300" />
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Longitude</label>
                            <input type="number" step="0.0000001" name="longitude" placeholder="106.8800" class="w-full text-xs rounded-lg border-slate-300" />
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Waktu Kejadian (Tanggal & Jam) *</label>
                        <input type="datetime-local" name="occurred_at" value="{{ now()->format('Y-m-d\TH:i') }}" required class="w-full text-xs rounded-lg border-slate-300" />
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Deskripsi Kejadian *</label>
                        <textarea name="description" rows="2" required placeholder="Rincian mengenai checkpoint ini..." class="w-full text-xs rounded-lg border-slate-300"></textarea>
                    </div>
                    <div class="pt-2 flex justify-end gap-2">
                        <button type="button" onclick="document.getElementById('trackingModal').classList.add('hidden')" class="px-3 py-1.5 rounded-lg text-slate-600 bg-slate-100 font-semibold">Batal</button>
                        <button type="submit" class="px-4 py-1.5 rounded-lg text-white bg-indigo-600 font-bold hover:bg-indigo-700">Simpan Checkpoint</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Flag Exception -->
        <div id="exceptionModal" class="hidden fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4">
            <div class="bg-white rounded-xl shadow-xl max-w-md w-full p-6 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h4 class="font-bold text-slate-800 text-sm">Laporkan Kendala / Gangguan (Exception)</h4>
                    <button onclick="document.getElementById('exceptionModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">&times;</button>
                </div>
                <form method="POST" action="{{ route('exceptions.store', $shipment->id) }}" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Jenis Kendala (Exception Type) *</label>
                        <select name="exception_type" required class="w-full text-xs rounded-lg border-slate-300">
                            <option value="CUSTOMS_HOLD" @selected(old('exception_type', $shipment->scenarioConfig?->primary_exception_type) === 'CUSTOMS_HOLD')>CUSTOMS_HOLD (Pemeriksaan / Tertahan di Bea Cukai)</option>
                            <option value="WEATHER_DELAY" @selected(old('exception_type', $shipment->scenarioConfig?->primary_exception_type) === 'WEATHER_DELAY')>WEATHER_DELAY (Peringatan Badai / Cuaca Buruk)</option>
                            <option value="PORT_CONGESTION" @selected(old('exception_type', $shipment->scenarioConfig?->primary_exception_type) === 'PORT_CONGESTION')>PORT_CONGESTION (Antrean / Kongesti Dermaga Pelabuhan)</option>
                            <option value="DAMAGED" @selected(old('exception_type', $shipment->scenarioConfig?->primary_exception_type) === 'DAMAGED')>DAMAGED (Kerusakan Fisik pada Kontainer / Kargo)</option>
                            <option value="MISROUTED" @selected(old('exception_type', $shipment->scenarioConfig?->primary_exception_type) === 'MISROUTED')>MISROUTED (Kargo Salah Jalur / Salah Pelabuhan Transit)</option>
                            <option value="DOCUMENTATION_ISSUE" @selected(old('exception_type', $shipment->scenarioConfig?->primary_exception_type) === 'DOCUMENTATION_ISSUE')>DOCUMENTATION_ISSUE (Sertifikat Impor / Dokumen Manifes Kurang)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tingkat Keparahan (Severity) *</label>
                        <select name="severity" required class="w-full text-xs rounded-lg border-slate-300">
                            <option value="LOW">LOW (Rendah - Tidak Berpengaruh Signifikan)</option>
                            <option value="MEDIUM" selected>MEDIUM (Sedang - Keterlambatan Waktu)</option>
                            <option value="HIGH">HIGH (Tinggi - Kritis & Berpotensi Merugikan)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Deskripsi Rinci Kendala *</label>
                        <textarea name="description" rows="3" required placeholder="Jelaskan penyebab kendala dan kondisi kargo saat ini..." class="w-full text-xs rounded-lg border-slate-300"></textarea>
                    </div>
                    <div class="pt-2 flex justify-end gap-2">
                        <button type="button" onclick="document.getElementById('exceptionModal').classList.add('hidden')" class="px-3 py-1.5 rounded-lg text-slate-600 bg-slate-100 font-semibold">Batal</button>
                        <button type="submit" class="px-4 py-1.5 rounded-lg text-white bg-rose-600 font-bold hover:bg-rose-700">Laporkan Kendala</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Leaflet.js Script for Interactive Map -->
    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const waypoints = {{ Illuminate\Support\Js::from($mapPoints) }};

            // Default fallback center: Singapore
            let centerLat = 1.2644;
            let centerLng = 103.8200;

            if (waypoints.length > 0) {
                centerLat = waypoints[0].lat;
                centerLng = waypoints[0].lng;
            }

            const map = L.map('map').setView([centerLat, centerLng], 4);

            // OpenStreetMap tile provider with attribution
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 18,
                attribution: '&copy; <a href="http://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);

            const latLngs = [];

            waypoints.forEach(function (pt) {
                latLngs.push([pt.lat, pt.lng]);

                // Create custom marker color based on point type
                let markerColor = '#6366f1'; // indigo
                if (pt.type === 'origin') markerColor = '#10b981'; // emerald
                if (pt.type === 'destination') markerColor = '#e11d48'; // rose

                const circleMarker = L.circleMarker([pt.lat, pt.lng], {
                    radius: pt.type === 'waypoint' ? 7 : 9,
                    fillColor: markerColor,
                    color: '#ffffff',
                    weight: 2,
                    opacity: 1,
                    fillOpacity: 0.9
                }).addTo(map);

                const popup = document.createElement('div');
                for (const value of [pt.name, pt.city, 'Status: ' + pt.status, 'Waktu: ' + (pt.timestamp || 'N/A'), pt.description]) {
                    if (value) {
                        const row = document.createElement('div');
                        row.textContent = value;
                        popup.appendChild(row);
                    }
                }
                circleMarker.bindPopup(popup);
            });

            // Draw polyline connecting all waypoints
            if (latLngs.length > 1) {
                const polyline = L.polyline(latLngs, {
                    color: '#4f46e5',
                    weight: 3,
                    opacity: 0.8,
                    dashArray: '6, 6'
                }).addTo(map);

                map.fitBounds(polyline.getBounds(), { padding: [40, 40] });
            }
        });
    </script>
    @endpush
</x-app-layout>
