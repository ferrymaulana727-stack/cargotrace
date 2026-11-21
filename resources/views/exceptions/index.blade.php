<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-2xl text-slate-800 leading-tight">
            {{ __('Operational Exceptions Log') }}
        </h2>
        <p class="text-sm text-slate-500 mt-1">Disruptions monitoring: customs holds, weather delays, port congestions, cargo damages.</p>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Filter Bar -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4">
                <form method="GET" action="{{ route('exceptions.index') }}" class="flex flex-wrap items-center gap-3">
                    <div>
                        <select name="status" class="text-xs rounded-lg border-slate-300">
                            <option value="">All Statuses</option>
                            <option value="OPEN" @selected(request('status') === 'OPEN')>OPEN</option>
                            <option value="INVESTIGATING" @selected(request('status') === 'INVESTIGATING')>INVESTIGATING</option>
                            <option value="RESOLVED" @selected(request('status') === 'RESOLVED')>RESOLVED</option>
                        </select>
                    </div>

                    <div>
                        <select name="severity" class="text-xs rounded-lg border-slate-300">
                            <option value="">All Severities</option>
                            <option value="LOW" @selected(request('severity') === 'LOW')>LOW</option>
                            <option value="MEDIUM" @selected(request('severity') === 'MEDIUM')>MEDIUM</option>
                            <option value="HIGH" @selected(request('severity') === 'HIGH')>HIGH</option>
                        </select>
                    </div>

                    <div>
                        <select name="exception_type" class="text-xs rounded-lg border-slate-300">
                            <option value="">All Types</option>
                            <option value="CUSTOMS_HOLD">CUSTOMS_HOLD</option>
                            <option value="WEATHER_DELAY">WEATHER_DELAY</option>
                            <option value="PORT_CONGESTION">PORT_CONGESTION</option>
                            <option value="DAMAGED">DAMAGED</option>
                            <option value="MISROUTED">MISROUTED</option>
                            <option value="DOCUMENTATION_ISSUE">DOCUMENTATION_ISSUE</option>
                        </select>
                    </div>

                    <button type="submit" class="px-4 py-2 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-sm">
                        Filter
                    </button>
                    <a href="{{ route('exceptions.index') }}" class="px-3 py-2 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">
                        Reset
                    </a>
                </form>
            </div>

            <!-- Exceptions Table -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                        <thead class="bg-slate-50 text-slate-600 font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="px-5 py-3.5">Shipment</th>
                                <th class="px-5 py-3.5">Type</th>
                                <th class="px-5 py-3.5">Severity</th>
                                <th class="px-5 py-3.5">Status</th>
                                <th class="px-5 py-3.5">Description</th>
                                <th class="px-5 py-3.5">Detected At</th>
                                <th class="px-5 py-3.5 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse($exceptions as $ex)
                                <tr class="hover:bg-slate-50/80 transition">
                                    <td class="px-5 py-3.5 font-bold text-indigo-600">
                                        <a href="{{ route('shipments.show', $ex->shipment_id) }}" class="hover:underline">
                                            {{ $ex->shipment?->shipment_number }}
                                        </a>
                                    </td>
                                    <td class="px-5 py-3.5 font-semibold text-slate-800">
                                        {{ $ex->exception_type }}
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold
                                            @if($ex->severity === 'HIGH') bg-rose-100 text-rose-800 border border-rose-300
                                            @elseif($ex->severity === 'MEDIUM') bg-amber-100 text-amber-800 border border-amber-300
                                            @else bg-slate-100 text-slate-700
                                            @endif">
                                            {{ $ex->severity }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold
                                            @if($ex->status === 'OPEN') bg-rose-50 text-rose-700 border border-rose-200
                                            @elseif($ex->status === 'INVESTIGATING') bg-amber-50 text-amber-700 border border-amber-200
                                            @else bg-emerald-50 text-emerald-700 border border-emerald-200
                                            @endif">
                                            {{ $ex->status }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-slate-600 max-w-xs truncate">
                                        {{ $ex->description }}
                                        @if($ex->resolution_notes)
                                            <div class="text-[10px] text-emerald-700 font-medium mt-0.5">Note: {{ $ex->resolution_notes }}</div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-slate-500">
                                        {{ \Carbon\Carbon::parse($ex->detected_at)->format('d M Y H:i') }}
                                    </td>
                                    <td class="px-5 py-3.5 text-right">
                                        <a href="{{ route('shipments.show', $ex->shipment_id) }}" class="px-2.5 py-1 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded">
                                            View Shipment &rarr;
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-5 py-8 text-center text-slate-400">
                                        No exceptions found matching current filters.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($exceptions->hasPages())
                    <div class="px-5 py-4 border-t border-slate-200 bg-slate-50">
                        {{ $exceptions->links() }}
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
