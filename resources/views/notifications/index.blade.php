<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-bold text-2xl text-slate-800 leading-tight">
                    {{ __('Kotak Pesan Notifikasi') }}
                </h2>
                <p class="text-sm text-slate-500 mt-1">Peringatan operasional, checkpoint perjalanan kargo, info keterlambatan, dan laporan kendala.</p>
            </div>
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button type="submit" class="px-3.5 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 shadow-sm transition">
                    Tandai Semua Dibaca &check;
                </button>
            </form>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">

            @forelse($notifications as $notif)
                <div class="rounded-xl border p-4 transition flex items-start justify-between gap-4
                    @if($notif->is_read) bg-white border-slate-200 opacity-75
                    @else bg-indigo-50/50 border-indigo-200 shadow-sm
                    @endif">
                    <div class="flex items-start gap-3">
                        <div class="w-9 h-9 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5
                            @if(!$notif->is_read) bg-indigo-600 text-white
                            @else bg-slate-100 text-slate-500
                            @endif">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                        </div>

                        <div>
                            <div class="flex items-center gap-2">
                                <h4 class="font-bold text-sm text-slate-800">{{ $notif->title }}</h4>
                                @if(!$notif->is_read)
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-extrabold bg-indigo-600 text-white">BARU</span>
                                @endif
                            </div>
                            <p class="text-xs text-slate-600 mt-1">{{ $notif->message }}</p>
                            <div class="mt-2 text-[11px] text-slate-400 flex items-center gap-2">
                                <span>{{ $notif->created_at->diffForHumans() }}</span>
                                @if($notif->shipment)
                                    &bull;
                                    <a href="{{ route('shipments.show', $notif->shipment_id) }}" class="text-indigo-600 hover:underline font-semibold">
                                        Lihat Kargo #{{ $notif->shipment->shipment_number }} &rarr;
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>

                    @if(!$notif->is_read)
                        <form method="POST" action="{{ route('notifications.read', $notif->id) }}">
                            @csrf
                            <button type="submit" class="text-xs font-semibold text-slate-500 hover:text-indigo-600 px-2.5 py-1 rounded hover:bg-slate-100 transition">
                                Tandai dibaca
                            </button>
                        </form>
                    @endif
                </div>
            @empty
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-12 text-center text-slate-400 text-xs">
                    Tidak ada notifikasi di kotak masuk Anda.
                </div>
            @endforelse

            @if($notifications->hasPages())
                <div class="pt-4">
                    {{ $notifications->links() }}
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
