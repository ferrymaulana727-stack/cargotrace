<x-app-layout>
    <x-slot name="header">
        @if(auth()->user()->isAdmin())
            <a href="{{ route('administration.index') }}" class="float-right text-sm font-semibold text-indigo-700">Administrasi</a>
        @endif
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <h2 class="font-bold text-2xl text-slate-800 leading-tight">
                    {{ __('Dasbor Visibilitas Pengiriman') }}
                </h2>
                <p class="text-sm text-slate-500 mt-1">Analitik pelacakan waktu-nyata, KPI skenario, dan pemantauan kendala aktif.</p>
            </div>
            @if(Auth::user()->isAdmin() || Auth::user()->isOperator())
                <div class="flex items-center gap-2">
                    <a href="{{ route('shipments.create') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150 shadow-sm">
                        <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        + Buat Pengiriman Baru
                    </a>
                </div>
            @endif
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- 1. Executive Summary Metric Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                <!-- Total Shipments -->
                <a href="{{ route('shipments.index') }}" class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 flex items-center justify-between hover:shadow-md hover:border-indigo-300 transition-all duration-150 cursor-pointer group">
                    <div>
                        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Pengiriman</p>
                        <p class="text-3xl font-extrabold text-slate-900 mt-1">{{ $totalShipments }}</p>
                        <p class="text-xs text-slate-400 mt-1">Total kargo terkelola</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center group-hover:bg-indigo-100 transition-colors">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                    </div>
                </a>

                <!-- In Transit -->
                <a href="{{ route('shipments.index', ['status' => 'IN_TRANSIT']) }}" class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 flex items-center justify-between hover:shadow-md hover:border-blue-300 transition-all duration-150 cursor-pointer group">
                    <div>
                        <p class="text-xs font-semibold text-blue-600 uppercase tracking-wider">Dalam Perjalanan</p>
                        <p class="text-3xl font-extrabold text-blue-700 mt-1">{{ $inTransitCount }}</p>
                        <p class="text-xs text-slate-400 mt-1">Sedang dalam pergerakan</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center group-hover:bg-blue-100 transition-colors">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    </div>
                </a>

                <!-- Delivered -->
                <a href="{{ route('shipments.index', ['status' => 'DELIVERED']) }}" class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 flex items-center justify-between hover:shadow-md hover:border-emerald-300 transition-all duration-150 cursor-pointer group">
                    <div>
                        <p class="text-xs font-semibold text-emerald-600 uppercase tracking-wider">Terkirim</p>
                        <p class="text-3xl font-extrabold text-emerald-700 mt-1">{{ $deliveredCount }}</p>
                        <p class="text-xs text-slate-400 mt-1">Berhasil sampai tujuan</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center group-hover:bg-emerald-100 transition-colors">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                </a>

                <!-- Delayed & Delay Rate -->
                <a href="{{ route('shipments.index', ['is_delayed' => '1']) }}" class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 flex items-center justify-between hover:shadow-md hover:border-rose-300 transition-all duration-150 cursor-pointer group">
                    <div>
                        <p class="text-xs font-semibold text-rose-600 uppercase tracking-wider">Terlambat</p>
                        <p class="text-3xl font-extrabold text-rose-700 mt-1">{{ $delayedCount }}</p>
                        <p class="text-xs text-rose-600 font-semibold mt-1">Rasio: {{ $delayRate }}%</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center group-hover:bg-rose-100 transition-colors">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </a>

                <!-- Open Exceptions -->
                <a href="{{ route('exceptions.index') }}" class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 flex items-center justify-between hover:shadow-md hover:border-amber-300 transition-all duration-150 cursor-pointer group">
                    <div>
                        <p class="text-xs font-semibold text-amber-600 uppercase tracking-wider">Kendala Terbuka</p>
                        <p class="text-3xl font-extrabold text-amber-700 mt-1">{{ $openExceptionsCount }}</p>
                        <p class="text-xs text-amber-600 font-semibold mt-1">Rasio: {{ $exceptionRate }}%</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center group-hover:bg-amber-100 transition-colors">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                </a>
            </div>

            <!-- 2. Unique Group Scenario Configurations & KPIs (Slide 23 PPT) -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between pb-4 border-b border-slate-200 gap-2">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 flex items-center gap-2">
                            <span class="inline-block w-2.5 h-2.5 rounded-full bg-indigo-600"></span>
                            Aturan Operasional Multi-Skenario & KPI (Grup A, B, C)
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">Aturan rute platform terpadu, ambang batas keterlambatan yang dapat disesuaikan, dan metrik performa khusus (Slide 23 PPT).</p>
                    </div>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                        3 Skenario Aktif
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-4">
                    @foreach($scenarioKpis as $sc)
                        <div class="rounded-xl border p-4 bg-slate-50 hover:bg-white transition
                            @if($sc['code'] === 'GROUP_A') border-blue-200
                            @elseif($sc['code'] === 'GROUP_B') border-purple-200
                            @else border-emerald-200
                            @endif">
                            <div class="flex items-center justify-between">
                                <span class="px-2 py-0.5 rounded text-xs font-bold
                                    @if($sc['code'] === 'GROUP_A') bg-blue-100 text-blue-800
                                    @elseif($sc['code'] === 'GROUP_B') bg-purple-100 text-purple-800
                                    @else bg-emerald-100 text-emerald-800
                                    @endif">
                                    {{ $sc['code'] }}
                                </span>
                                <span class="text-xs text-slate-500 font-medium">{{ $sc['shipment_count'] }} Pengiriman</span>
                            </div>

                            <h4 class="font-bold text-slate-800 text-sm mt-2">{{ $sc['name'] }}</h4>
                            <p class="text-xs text-slate-500 flex items-center gap-1 mt-1">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                </svg>
                                {{ $sc['route'] }}
                            </p>

                            <div class="mt-4 pt-3 border-t border-slate-200/80 space-y-1.5 text-xs">
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Batas Keterlambatan:</span>
                                    <span class="font-bold text-slate-800">{{ $sc['delay_threshold_hours'] }} Jam · {{ $sc['sla_breach_count'] }} melampaui ambang</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Kendala Utama:</span>
                                    <span class="font-semibold text-rose-600">{{ $sc['primary_exception_type'] }}</span>
                                </div>
                                <div class="flex justify-between items-center pt-2 border-t border-dashed border-slate-200">
                                    <span class="text-slate-600 font-medium">{{ $sc['kpi_metric_name'] }}:</span>
                                    <span class="font-extrabold text-sm text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded">{{ $sc['kpi_value'] }}</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- 3. Operational Visual Analytics (Chart.js) -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Status Distribution Chart -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                    <h3 class="font-bold text-slate-900 text-base mb-1">Distribusi Status Siklus Hidup Pengiriman</h3>
                    <p class="text-xs text-slate-500 mb-4">Perkembangan status waktu-nyata dari DIBUAT hingga TERKIRIM.</p>
                    <div class="h-64 flex items-center justify-center">
                        <canvas id="statusChart"></canvas>
                    </div>
                </div>

                <!-- Carrier Volume Distribution Chart -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                    <h3 class="font-bold text-slate-900 text-base mb-1">Pengiriman Aktif Berdasarkan Perusahaan Ekspedisi</h3>
                    <p class="text-xs text-slate-500 mb-4">Distribusi beban operasional ekspedisi (Maersk, Evergreen, Garuda Cargo, DHL, FedEx).</p>
                    <div class="h-64 flex items-center justify-center">
                        <canvas id="carrierChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- 4. Recent Shipments Table -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="p-5 border-b border-slate-200 flex items-center justify-between">
                    <div>
                        <h3 class="font-bold text-slate-900 text-base">Aktivitas Pengiriman Terkini</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Pergerakan kargo terbaru yang tercatat di dalam basis data sistem.</p>
                    </div>
                    <a href="{{ route('shipments.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 flex items-center gap-1">
                        Lihat Semua Pengiriman &rarr;
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                        <thead class="bg-slate-50 text-slate-600 font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="px-5 py-3">No. Pengiriman</th>
                                <th class="px-5 py-3">Rute (Asal &rarr; Tujuan)</th>
                                <th class="px-5 py-3">Ekspedisi</th>
                                <th class="px-5 py-3">Pelanggan</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3">Status Waktu</th>
                                <th class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse($recentShipments as $s)
                                <tr class="hover:bg-slate-50/80 transition">
                                    <td class="px-5 py-3.5 font-bold text-indigo-600">
                                        <a href="{{ route('shipments.show', $s->id) }}" class="hover:underline">
                                             {{ $s->shipment_number }}
                                        </a>
                                    </td>
                                    <td class="px-5 py-3.5 text-slate-700">
                                        <div class="font-medium">{{ $s->originLocation?->city }} &rarr; {{ $s->destinationLocation?->city }}</div>
                                        <div class="text-[10px] text-slate-400">{{ $s->cargo_type }} &bull; {{ number_format($s->weight_kg, 0) }} kg</div>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-700">
                                            {{ $s->carrier?->code }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-slate-600 font-medium">
                                        {{ $s->customer?->name }}
                                    </td>
                                    <td class="px-5 py-3.5">
                                        @php
                                            $statusLabels = [
                                                'CREATED'    => 'DIBUAT',
                                                'BOOKED'     => 'DIPESAN',
                                                'PICKED_UP'  => 'DIJEMPUT',
                                                'IN_TRANSIT' => 'DALAM PERJALANAN',
                                                'DELIVERED'  => 'TERKIRIM',
                                            ];
                                            $statusClasses = [
                                                'CREATED'    => 'bg-slate-100 text-slate-700',
                                                'BOOKED'     => 'bg-blue-50 text-blue-700 border border-blue-200',
                                                'PICKED_UP'  => 'bg-cyan-50 text-cyan-700 border border-cyan-200',
                                                'IN_TRANSIT' => 'bg-indigo-50 text-indigo-700 border border-indigo-200',
                                                'DELIVERED'  => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                                            ];
                                        @endphp
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $statusClasses[$s->status] ?? 'bg-slate-100 text-slate-700' }}">
                                            {{ $statusLabels[$s->status] ?? $s->status }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        @if($s->is_delayed)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-rose-100 text-rose-800">
                                                Terlambat (+{{ round($s->delay_duration_minutes / 60, 1) }} jam)
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-emerald-50 text-emerald-700">
                                                Tepat Waktu
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-right">
                                        <a href="{{ route('shipments.show', $s->id) }}" class="inline-flex items-center px-2.5 py-1 text-xs font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 rounded transition">
                                            Lacak &rarr;
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-5 py-8 text-center text-slate-400">
                                        Belum ada data pengiriman. Klik "+ Buat Pengiriman Baru" untuk menambahkan data.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Chart 1: Status Distribution
            const statusCtx = document.getElementById('statusChart').getContext('2d');
            new Chart(statusCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Dibuat', 'Dipesan', 'Dijemput', 'Dalam Perjalanan', 'Terkirim'],
                    datasets: [{
                        data: [
                            {{ $statusCounts['CREATED'] ?? 0 }},
                            {{ $statusCounts['BOOKED'] ?? 0 }},
                            {{ $statusCounts['PICKED_UP'] ?? 0 }},
                            {{ $statusCounts['IN_TRANSIT'] ?? 0 }},
                            {{ $statusCounts['DELIVERED'] ?? 0 }}
                        ],
                        backgroundColor: [
                            '#94a3b8',
                            '#38bdf8',
                            '#06b6d4',
                            '#6366f1',
                            '#10b981'
                        ],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' }
                    }
                }
            });

            // Chart 2: Shipments by Carrier
            const carrierCtx = document.getElementById('carrierChart').getContext('2d');
            new Chart(carrierCtx, {
                type: 'bar',
                data: {
                    labels: {!! json_encode($carrierLabels) !!},
                    datasets: [{
                        label: 'Pengiriman Aktif',
                        data: {!! json_encode($carrierCounts) !!},
                        backgroundColor: '#6366f1',
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0 }
                        }
                    },
                    plugins: {
                        legend: { display: false }
                    }
                }
            });
        });
    </script>
    @endpush
</x-app-layout>
