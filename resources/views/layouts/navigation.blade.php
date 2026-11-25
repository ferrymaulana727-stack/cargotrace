<nav x-data="{ open: false }" class="bg-slate-900 border-b border-slate-800 text-white shadow-md">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex items-center">
                <!-- Logo -->
                <div class="shrink-0 flex items-center gap-3">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2 text-white font-bold text-lg tracking-wider">
                        <div class="w-9 h-9 rounded-lg bg-indigo-600 flex items-center justify-center text-white shadow-sm">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                            </svg>
                        </div>
                        <span class="text-xl font-extrabold text-white">Cargo<span class="text-indigo-400">Trace</span></span>
                    </a>
                </div>

                <!-- Navigation Links (Desktop) -->
                <div class="hidden space-x-2 sm:-my-px sm:ms-8 sm:flex">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" class="text-slate-300 hover:text-white px-3 py-2 text-sm font-medium rounded-md">
                        {{ __('Dasbor') }}
                    </x-nav-link>

                    <x-nav-link :href="route('shipments.index')" :active="request()->routeIs('shipments.*')" class="text-slate-300 hover:text-white px-3 py-2 text-sm font-medium rounded-md">
                        {{ __('Pengiriman') }}
                    </x-nav-link>

                    <x-nav-link :href="route('exceptions.index')" :active="request()->routeIs('exceptions.*')" class="text-slate-300 hover:text-white px-3 py-2 text-sm font-medium rounded-md">
                        {{ __('Kendala') }}
                    </x-nav-link>

                    @if(Auth::user()->isAdmin() || Auth::user()->isOperator())
                        <x-nav-link :href="route('carriers.index')" :active="request()->routeIs('carriers.*')" class="text-slate-300 hover:text-white px-3 py-2 text-sm font-medium rounded-md">
                            {{ __('Ekspedisi') }}
                        </x-nav-link>

                        <x-nav-link :href="route('locations.index')" :active="request()->routeIs('locations.*')" class="text-slate-300 hover:text-white px-3 py-2 text-sm font-medium rounded-md">
                            {{ __('Lokasi') }}
                        </x-nav-link>
                    @endif

                    @if(Auth::user()->isAdmin())
                        <x-nav-link :href="route('audit-logs.index')" :active="request()->routeIs('audit-logs.*')" class="text-slate-300 hover:text-white px-3 py-2 text-sm font-medium rounded-md">
                            {{ __('Log Audit') }}
                        </x-nav-link>
                    @endif
                </div>
            </div>

            <!-- Settings & Profile & Notifications (Desktop) -->
            <div class="hidden sm:flex sm:items-center sm:ms-6 gap-3">
                <!-- Notifications Bell -->
                <a href="{{ route('notifications.index') }}" class="relative p-2 text-slate-300 hover:text-white rounded-lg hover:bg-slate-800 transition">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                    @php
                        $unreadCount = \App\Models\Notification::where('user_id', Auth::id())->where('is_read', false)->count();
                    @endphp
                    @if($unreadCount > 0)
                        <span class="absolute top-1 right-1 inline-flex items-center justify-center px-1.5 py-0.5 text-xs font-bold leading-none text-white bg-rose-500 rounded-full">
                            {{ $unreadCount }}
                        </span>
                    @endif
                </a>

                <!-- User Role Badge -->
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold
                    @if(Auth::user()->isAdmin()) bg-amber-900/60 text-amber-300 border border-amber-700
                    @elseif(Auth::user()->isOperator()) bg-indigo-900/60 text-indigo-300 border border-indigo-700
                    @else bg-emerald-900/60 text-emerald-300 border border-emerald-700
                    @endif">
                    @if(Auth::user()->isAdmin())
                        ADMINISTRATOR
                    @elseif(Auth::user()->isOperator())
                        OPERATOR
                    @else
                        PELANGGAN
                    @endif
                </span>

                <!-- Settings Dropdown -->
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-slate-200 bg-slate-800 hover:text-white hover:bg-slate-700 focus:outline-none transition ease-in-out duration-150">
                            <div>{{ Auth::user()->name }}</div>
                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profil Saya') }}
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                {{ __('Keluar') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger Button (Mobile) -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-slate-400 hover:text-white hover:bg-slate-800 focus:outline-none focus:bg-slate-800 focus:text-white transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu (Mobile) -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden bg-slate-800 border-t border-slate-700">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" class="text-slate-200">
                {{ __('Dasbor') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('shipments.index')" :active="request()->routeIs('shipments.*')" class="text-slate-200">
                {{ __('Pengiriman') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('exceptions.index')" :active="request()->routeIs('exceptions.*')" class="text-slate-200">
                {{ __('Kendala') }}
            </x-responsive-nav-link>
            @if(Auth::user()->isAdmin() || Auth::user()->isOperator())
                <x-responsive-nav-link :href="route('carriers.index')" :active="request()->routeIs('carriers.*')" class="text-slate-200">
                    {{ __('Ekspedisi') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('locations.index')" :active="request()->routeIs('locations.*')" class="text-slate-200">
                    {{ __('Lokasi') }}
                </x-responsive-nav-link>
            @endif
            @if(Auth::user()->isAdmin())
                <x-responsive-nav-link :href="route('audit-logs.index')" :active="request()->routeIs('audit-logs.*')" class="text-slate-200">
                    {{ __('Log Audit') }}
                </x-responsive-nav-link>
            @endif
            <x-responsive-nav-link :href="route('notifications.index')" :active="request()->routeIs('notifications.*')" class="text-slate-200">
                {{ __('Notifikasi') }}
            </x-responsive-nav-link>
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-slate-700">
            <div class="px-4 flex items-center justify-between">
                <div>
                    <div class="font-medium text-base text-white">{{ Auth::user()->name }}</div>
                    <div class="font-medium text-sm text-slate-400">{{ Auth::user()->email }}</div>
                </div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-900 text-indigo-300 border border-indigo-700">
                    @if(Auth::user()->isAdmin())
                        ADMINISTRATOR
                    @elseif(Auth::user()->isOperator())
                        OPERATOR
                    @else
                        PELANGGAN
                    @endif
                </span>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')" class="text-slate-200">
                    {{ __('Profil Saya') }}
                </x-responsive-nav-link>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();" class="text-slate-200">
                        {{ __('Keluar') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
