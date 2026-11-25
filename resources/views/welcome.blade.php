<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-900">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name', 'CargoTrace') }} — Platform Pelacakan & Visibilitas Pengiriman Global</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Scripts & Styles via Vite -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-slate-100 min-h-screen flex flex-col justify-between bg-slate-950">
        <!-- Navigation Bar -->
        <header class="w-full border-b border-slate-800 bg-slate-900/80 backdrop-blur-md sticky top-0 z-50">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg bg-indigo-600 flex items-center justify-center text-white shadow-md">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                    </div>
                    <span class="text-xl font-extrabold text-white">Cargo<span class="text-indigo-400">Trace</span></span>
                </div>

                <nav class="flex items-center gap-3">
                    @auth
                        <a href="{{ url('/dashboard') }}" class="px-4 py-2 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-sm transition">
                            Masuk ke Dasbor &rarr;
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="px-4 py-2 text-xs font-semibold text-slate-300 hover:text-white transition">
                            Masuk
                        </a>
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="px-4 py-2 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-sm transition">
                                Daftar Akun
                            </a>
                        @endif
                    @endauth
                </nav>
            </div>
        </header>

        <!-- Hero Section -->
        <main class="flex-1 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 flex flex-col items-center justify-center text-center">
            <span class="px-3 py-1 rounded-full text-xs font-extrabold tracking-wider bg-indigo-900/60 text-indigo-300 border border-indigo-700 uppercase mb-4">
                UAS Web Programming 2 — Portofolio Mandiri
            </span>

            <h1 class="text-4xl sm:text-6xl font-black text-white tracking-tight max-w-4xl leading-tight">
                Platform Visibilitas & Pelacakan <span class="text-indigo-400">Pengiriman Kargo Global</span>
            </h1>

            <p class="mt-6 text-base sm:text-lg text-slate-400 max-w-2xl leading-relaxed">
                Pantau pergerakan kontainer pelayaran internasional, jalur udara, titik singgah pelabuhan (waypoints), kondisi cuaca live, dan deteksi keterlambatan berbasis SLA secara terpadu.
            </p>

            <div class="mt-8 flex flex-col sm:flex-row items-center gap-4">
                @auth
                    <a href="{{ route('dashboard') }}" class="px-8 py-3.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm rounded-xl shadow-lg transition">
                        Buka Dasbor Visibilitas &rarr;
                    </a>
                @else
                    <a href="{{ route('login') }}" class="px-8 py-3.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm rounded-xl shadow-lg transition">
                        Mulai Pelacakan Sekarang &rarr;
                    </a>
                @endauth
            </div>

            <!-- Features Highlights Grid -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-16 w-full text-left">
                <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-6 shadow-sm">
                    <div class="w-10 h-10 rounded-xl bg-blue-500/10 text-blue-400 flex items-center justify-center mb-4">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                        </svg>
                    </div>
                    <h3 class="font-bold text-white text-base">Peta Interaktif & Checkpoint</h3>
                    <p class="text-xs text-slate-400 mt-2 leading-relaxed">Visualisasi rute kapal laut dan pesawat menggunakan OpenStreetMap dan Leaflet.js dengan pencatatan histori perjalanan permanen.</p>
                </div>

                <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-6 shadow-sm">
                    <div class="w-10 h-10 rounded-xl bg-indigo-500/10 text-indigo-400 flex items-center justify-center mb-4">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <h3 class="font-bold text-white text-base">Kalkulasi Keterlambatan (ETA)</h3>
                    <p class="text-xs text-slate-400 mt-2 leading-relaxed">Perhitungan selisih menit keterlambatan deterministik dan penandaan tingkat keparahan (LOW, MEDIUM, HIGH) sesuai batas SLA skenario.</p>
                </div>

                <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-6 shadow-sm">
                    <div class="w-10 h-10 rounded-xl bg-amber-500/10 text-amber-400 flex items-center justify-center mb-4">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <h3 class="font-bold text-white text-base">Manajemen Kendala (Exceptions)</h3>
                    <p class="text-xs text-slate-400 mt-2 leading-relaxed">Penyelesaian cepat kendala lapangan pabean (Customs Hold), cuaca ekstrem (Weather Delay), kongesti pelabuhan, dan manifes dokumen.</p>
                </div>
            </div>
        </main>

        <!-- Footer -->
        <footer class="border-t border-slate-800 py-6 text-center text-xs text-slate-500">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-2">
                <p><strong>CargoTrace</strong> &copy; {{ date('Y') }} — UAS Web Programming 2</p>
                <p>Data peta &copy; OpenStreetMap kontributor | Cuaca via Open-Meteo API</p>
            </div>
        </footer>
    </body>
</html>
