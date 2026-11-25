<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-2xl text-slate-800 leading-tight">
            {{ __('Jejak Audit Keamanan & Log Aktivitas Sistem') }}
        </h2>
        <p class="text-sm text-slate-500 mt-1">Catatan administratif forensik yang permanen (immutable) mengenai aksi pengguna, perubahan entitas, dan aktor (Slide 10 PPT).</p>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Filter Card -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4">
                <form method="GET" action="{{ route('audit-logs.index') }}" class="flex flex-wrap items-center gap-3">
                    <div>
                        <select name="action" class="text-xs rounded-lg border-slate-300">
                            <option value="">Semua Aksi</option>
                            <option value="LOGIN" @selected(request('action') === 'LOGIN')>LOGIN (Masuk)</option>
                            <option value="LOGOUT" @selected(request('action') === 'LOGOUT')>LOGOUT (Keluar)</option>
                            <option value="CREATE" @selected(request('action') === 'CREATE')>CREATE (Tambah Data)</option>
                            <option value="UPDATE" @selected(request('action') === 'UPDATE')>UPDATE (Ubah Data)</option>
                            <option value="DELETE" @selected(request('action') === 'DELETE')>DELETE (Hapus Data)</option>
                            <option value="STATUS_CHANGE" @selected(request('action') === 'STATUS_CHANGE')>STATUS_CHANGE (Ubah Status)</option>
                        </select>
                    </div>

                    <div>
                        <input type="text" name="entity_type" value="{{ request('entity_type') }}" placeholder="Filter Entitas (cth: Shipment)" class="text-xs rounded-lg border-slate-300" />
                    </div>

                    <button type="submit" class="px-4 py-2 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-sm">
                        Filter Log
                    </button>
                    <a href="{{ route('audit-logs.index') }}" class="px-3 py-2 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">
                        Reset
                    </a>
                </form>
            </div>

            <!-- Audit Logs Table -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                        <thead class="bg-slate-50 text-slate-600 font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="px-5 py-3.5">Waktu (WIB / UTC)</th>
                                <th class="px-5 py-3.5">Aktor / Pengguna</th>
                                <th class="px-5 py-3.5">Aksi</th>
                                <th class="px-5 py-3.5">Entitas Sasaran</th>
                                <th class="px-5 py-3.5">Rincian Perubahan Data (Payload)</th>
                                <th class="px-5 py-3.5">Alamat IP</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse($logs as $log)
                                <tr class="hover:bg-slate-50/80 transition">
                                    <td class="px-5 py-3.5 text-slate-500 font-mono text-[11px] whitespace-nowrap">
                                        {{ $log->created_at->format('Y-m-d H:i:s') }}
                                    </td>
                                    <td class="px-5 py-3.5 text-slate-800 font-medium">
                                        {{ $log->user?->name ?? 'Sistem' }}
                                        <div class="text-[10px] text-slate-400">{{ $log->user?->email }}</div>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-extrabold
                                            @if($log->action === 'CREATE') bg-emerald-100 text-emerald-800
                                            @elseif($log->action === 'UPDATE' || $log->action === 'STATUS_CHANGE') bg-indigo-100 text-indigo-800
                                            @elseif($log->action === 'DELETE') bg-rose-100 text-rose-800
                                            @else bg-slate-100 text-slate-800
                                            @endif">
                                            {{ $log->action }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-slate-700 font-mono text-[11px]">
                                        {{ class_basename($log->entity_type) }} #{{ $log->entity_id }}
                                    </td>
                                    <td class="px-5 py-3.5 text-slate-600 max-w-sm truncate text-[11px]">
                                        @if($log->new_values)
                                            <span class="font-mono">{{ json_encode($log->new_values) }}</span>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-slate-400 font-mono text-[11px]">
                                        {{ $log->ip_address ?? '127.0.0.1' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-8 text-center text-slate-400">Belum ada riwayat jejak audit yang tercatat.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($logs->hasPages())
                    <div class="px-5 py-4 border-t border-slate-200 bg-slate-50">
                        {{ $logs->links() }}
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
