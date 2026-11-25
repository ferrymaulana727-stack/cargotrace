<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'CargoTrace') }} — Platform Pelacakan & Visibilitas Pengiriman Global</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Leaflet.js for Interactive Map (OpenStreetMap) -->
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

        <!-- Chart.js for Operational Dashboard Analytics -->
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

        <!-- Scripts & Styles via Vite -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            /* Custom Leaflet pulse marker */
            .leaflet-popup-content-wrapper {
                border-radius: 0.5rem;
                box-shadow: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
            }
        </style>
    </head>
    <body class="font-sans antialiased text-slate-900 h-full flex flex-col">
        <div class="min-h-screen bg-slate-100 flex flex-col">
            @include('layouts.navigation')

            <!-- Global Alert Banners -->
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full mt-4">
                @if (session('success'))
                    <div class="rounded-md bg-emerald-50 p-4 border border-emerald-200 mb-4">
                        <div class="flex items-center">
                            <svg class="h-5 w-5 text-emerald-500 mr-2 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span class="text-sm font-medium text-emerald-800">{{ session('success') }}</span>
                        </div>
                    </div>
                @endif

                @if (session('error'))
                    <div class="rounded-md bg-rose-50 p-4 border border-rose-200 mb-4">
                        <div class="flex items-center">
                            <svg class="h-5 w-5 text-rose-500 mr-2 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span class="text-sm font-medium text-rose-800">{{ session('error') }}</span>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Page Heading -->
            @isset($header)
                <header class="bg-white shadow-sm border-b border-slate-200">
                    <div class="max-w-7xl mx-auto py-4 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main class="flex-1 pb-12">
                {{ $slot }}
            </main>

            <!-- Footer with Academic Attribution & OpenStreetMap License Notice -->
            <footer class="bg-white border-t border-slate-200 py-4 text-center text-xs text-slate-500">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-2">
                    <p><strong>CargoTrace</strong> &copy; {{ date('Y') }} — Proyek Portofolio UAS Web Programming 2</p>
                    <p>Ubin peta &copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" class="underline hover:text-indigo-600">OpenStreetMap</a> kontributor | Data cuaca via <a href="https://open-meteo.com/" target="_blank" class="underline hover:text-indigo-600">Open-Meteo</a></p>
                </div>
            </footer>
        </div>

        @stack('scripts')
    </body>
</html>
