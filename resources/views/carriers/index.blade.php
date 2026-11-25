<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-bold text-2xl text-slate-800 leading-tight">
                    {{ __('Direktori Perusahaan Ekspedisi (Carriers)') }}
                </h2>
                <p class="text-sm text-slate-500 mt-1">Perusahaan pelayaran laut, kargo udara, dan mitra logistik transportasi multi-moda.</p>
            </div>
            @if(Auth::user()->isAdmin())
                <button onclick="document.getElementById('carrierModal').classList.remove('hidden')" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-lg shadow-sm">
                    + Tambah Ekspedisi Baru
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
                                <th class="px-5 py-3.5">Kode</th>
                                <th class="px-5 py-3.5">Nama Ekspedisi</th>
                                <th class="px-5 py-3.5">Moda Kargo</th>
                                <th class="px-5 py-3.5">Kontak</th>
                                <th class="px-5 py-3.5">Situs Web</th>
                                <th class="px-5 py-3.5">Pengiriman Aktif</th>
                                <th class="px-5 py-3.5">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse($carriers as $car)
                                <tr>
                                    <td class="px-5 py-3.5 font-bold text-indigo-600">{{ $car->code }}</td>
                                    <td class="px-5 py-3.5 font-semibold text-slate-800">{{ $car->name }}</td>
                                    <td class="px-5 py-3.5">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-slate-100 text-slate-700">
                                            {{ $car->type }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-slate-600">
                                        <div>{{ $car->contact_email ?? 'N/A' }}</div>
                                        <div class="text-[10px] text-slate-400">{{ $car->contact_phone }}</div>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        @if($car->website)
                                            <a href="{{ $car->website }}" target="_blank" class="text-indigo-600 hover:underline">
                                                Buka Tautan &nearr;
                                            </a>
                                        @else
                                            <span class="text-slate-400">N/A</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 font-bold text-slate-800">
                                        {{ $car->shipments_count }}
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            Aktif
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-5 py-8 text-center text-slate-400">Belum ada data ekspedisi yang terdaftar.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($carriers->hasPages())
                    <div class="px-5 py-4 border-t border-slate-200 bg-slate-50">
                        {{ $carriers->links() }}
                    </div>
                @endif
            </div>

        </div>
    </div>

    <!-- Modal: Add Carrier -->
    @if(Auth::user()->isAdmin())
        <div id="carrierModal" class="hidden fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4">
            <div class="bg-white rounded-xl shadow-xl max-w-md w-full p-6 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h4 class="font-bold text-slate-800 text-sm">Tambah Ekspedisi Baru</h4>
                    <button onclick="document.getElementById('carrierModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">&times;</button>
                </div>
                <form method="POST" action="{{ route('carriers.store') }}" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Kode Ekspedisi *</label>
                        <input type="text" name="code" required placeholder="cth: MAERSK, DHL, GIA" class="w-full text-xs rounded-lg border-slate-300" />
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Nama Perusahaan Ekspedisi *</label>
                        <input type="text" name="name" required placeholder="cth: Maersk Line, PT Garuda Cargo" class="w-full text-xs rounded-lg border-slate-300" />
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Moda Kargo (Freight Type) *</label>
                        <select name="type" required class="w-full text-xs rounded-lg border-slate-300">
                            <option value="SHIPPING">SHIPPING (Kapal Laut / Ocean)</option>
                            <option value="AIR">AIR (Pesawat Udara / Aviation)</option>
                            <option value="LAND">LAND (Darat / Truk & Kereta)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Email Operasional</label>
                        <input type="email" name="contact_email" placeholder="ops@carrier.com" class="w-full text-xs rounded-lg border-slate-300" />
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Nomor Telepon</label>
                        <input type="text" name="contact_phone" placeholder="+62-21-..." class="w-full text-xs rounded-lg border-slate-300" />
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Alamat Situs Web</label>
                        <input type="url" name="website" placeholder="https://..." class="w-full text-xs rounded-lg border-slate-300" />
                    </div>
                    <div class="pt-2 flex justify-end gap-2">
                        <button type="button" onclick="document.getElementById('carrierModal').classList.add('hidden')" class="px-3 py-1.5 rounded-lg text-slate-600 bg-slate-100 font-semibold">Batal</button>
                        <button type="submit" class="px-4 py-1.5 rounded-lg text-white bg-indigo-600 font-bold hover:bg-indigo-700">Simpan Ekspedisi</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</x-app-layout>
