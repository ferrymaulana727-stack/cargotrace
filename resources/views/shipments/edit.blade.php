<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-bold text-2xl text-slate-800 leading-tight">
                    Edit Pengiriman #{{ $shipment->shipment_number }}
                </h2>
                <p class="text-sm text-slate-500 mt-1">Perbarui parameter kargo, penyesuaian rute, atau jadwal waktu estimasi.</p>
            </div>
            <a href="{{ route('shipments.show', $shipment->id) }}" class="text-xs font-semibold text-slate-600 bg-white border border-slate-300 px-3 py-2 rounded-lg hover:bg-slate-50 transition">
                &larr; Kembali ke Detail
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <form method="POST" action="{{ route('shipments.update', $shipment->id) }}" class="p-6 space-y-6">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Carrier -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Perusahaan Ekspedisi</label>
                            <select name="carrier_id" class="w-full text-xs rounded-lg border-slate-300">
                                @foreach($carriers as $car)
                                    <option value="{{ $car->id }}" @selected(old('carrier_id', $shipment->carrier_id) == $car->id)>
                                        {{ $car->name }} ({{ $car->code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Cargo Type -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Kargo</label>
                            <input type="text" name="cargo_type" value="{{ old('cargo_type', $shipment->cargo_type) }}" required class="w-full text-xs rounded-lg border-slate-300" />
                        </div>

                        <!-- Weight -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Berat Total (kg)</label>
                            <input type="number" step="0.01" name="weight_kg" value="{{ old('weight_kg', $shipment->weight_kg) }}" required class="w-full text-xs rounded-lg border-slate-300" />
                        </div>

                        <!-- Volume -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Volume Total (CBM)</label>
                            <input type="number" step="0.001" name="volume_cbm" value="{{ old('volume_cbm', $shipment->volume_cbm) }}" class="w-full text-xs rounded-lg border-slate-300" />
                        </div>

                        <!-- Expected Departure -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Jadwal Keberangkatan</label>
                            <input type="datetime-local" name="expected_departure" value="{{ old('expected_departure', $shipment->expected_departure?->format('Y-m-d\TH:i')) }}" required class="w-full text-xs rounded-lg border-slate-300" />
                        </div>

                        <!-- Expected Arrival -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Jadwal Kedatangan</label>
                            <input type="datetime-local" name="expected_arrival" value="{{ old('expected_arrival', $shipment->expected_arrival?->format('Y-m-d\TH:i')) }}" required class="w-full text-xs rounded-lg border-slate-300" />
                        </div>

                        <!-- Estimated Arrival (used for Delay calculation) -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Estimasi Kedatangan (ETA)</label>
                            <input type="datetime-local" name="estimated_arrival" value="{{ old('estimated_arrival', $shipment->estimated_arrival?->format('Y-m-d\TH:i')) }}" class="w-full text-xs rounded-lg border-slate-300" />
                            <span class="text-[10px] text-slate-400">Jika ETA > Jadwal Kedatangan, sistem otomatis menandai kargo terlambat.</span>
                        </div>
                    </div>

                    <!-- Notes -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Operasional</label>
                        <textarea name="notes" rows="3" class="w-full text-xs rounded-lg border-slate-300">{{ old('notes', $shipment->notes) }}</textarea>
                    </div>

                    <div class="pt-4 border-t border-slate-200 flex items-center justify-between">
                        <!-- Delete button (form) -->
                        <button type="button" onclick="if(confirm('Apakah Anda yakin ingin menghapus data pengiriman ini?')) document.getElementById('deleteForm').submit();" class="text-xs font-bold text-rose-600 hover:text-rose-800">
                            Hapus Pengiriman
                        </button>

                        <div class="flex items-center gap-2">
                            <a href="{{ route('shipments.show', $shipment->id) }}" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:text-slate-800">
                                Batal
                            </a>
                            <button type="submit" class="px-6 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-lg shadow-sm">
                                Simpan Perubahan
                            </button>
                        </div>
                    </div>
                </form>

                <form id="deleteForm" method="POST" action="{{ route('shipments.destroy', $shipment->id) }}" class="hidden">
                    @csrf
                    @method('DELETE')
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
