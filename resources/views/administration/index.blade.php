<x-app-layout>
    <x-slot name="header"><h1 class="text-xl font-semibold">Administrasi CargoTrace</h1></x-slot>
    <div class="mx-auto max-w-6xl space-y-6 px-4 py-6">
        @if(session('success'))
            <p role="status" class="rounded bg-green-50 p-3 text-green-900">{{ session('success') }}</p>
        @endif
        @if($errors->any())
            <ul role="alert" class="rounded bg-red-50 p-3 text-red-900">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        @endif
        <section class="space-y-3 rounded-lg bg-white p-4">
            <h2 class="font-semibold">Pengguna</h2>
            @foreach($users as $user)
                <form method="POST" action="{{ route('administration.users.update', $user) }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    @method('PATCH')
                    <p class="min-w-56">{{ $user->name }} · {{ $user->email }}</p>
                    @if(auth()->id() === $user->id)
                        <p>{{ $user->role }}</p>
                    @else
                        <label class="text-sm">Role
                            <select name="role" class="rounded border-slate-300">
                                @foreach(['admin', 'operator', 'customer'] as $role)
                                    <option value="{{ $role }}" @selected($user->role === $role)>{{ $role }}</option>
                                @endforeach
                            </select>
                        </label>
                        <x-primary-button>Simpan role</x-primary-button>
                    @endif
                </form>
            @endforeach
            {{ $users->links() }}
        </section>
        <section class="space-y-3 rounded-lg bg-white p-4">
            <h2 class="font-semibold">Profil skenario</h2>
            @foreach($scenarios as $scenario)
                <form method="POST" action="{{ route('administration.scenarios.update', $scenario) }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    @method('PATCH')
                    <p>{{ $scenario->code }}</p>
                    <label class="text-sm">Rute
                        <input name="route_description" required value="{{ $scenario->route_description }}" class="block rounded border-slate-300">
                    </label>
                    <label class="text-sm">Ambang (jam)
                        <input name="delay_threshold_hours" type="number" min="1" max="720" required value="{{ $scenario->delay_threshold_hours }}" class="block w-28 rounded border-slate-300">
                    </label>
                    <label class="text-sm">Exception utama
                        <select name="primary_exception_type" class="block rounded border-slate-300">
                            @foreach(['CUSTOMS_HOLD','WEATHER_DELAY','PORT_CONGESTION','DAMAGED','MISROUTED','DOCUMENTATION_ISSUE'] as $type)
                                <option value="{{ $type }}" @selected($scenario->primary_exception_type === $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                    </label>
                    <x-primary-button>Simpan skenario</x-primary-button>
                </form>
            @endforeach
        </section>
        @foreach(['carriers' => ['Ekspedisi', $carriers], 'locations' => ['Lokasi', $locations]] as $resource => [$title, $records])
            <section class="space-y-3 rounded-lg bg-white p-4">
                <h2 class="font-semibold">{{ $title }}</h2>
                @foreach($records as $record)
                    <form method="POST" action="{{ route("administration.$resource.update", $record) }}" class="flex flex-wrap items-end gap-3">
                        @csrf
                        @method('PATCH')
                        <p>{{ $record->code }}</p>
                        <label class="text-sm">Nama
                            <input name="name" required value="{{ $record->name }}" class="rounded border-slate-300">
                        </label>
                        <label class="text-sm">Status
                            <select name="is_active" class="rounded border-slate-300">
                                <option value="1" @selected($record->is_active)>Aktif</option>
                                <option value="0" @selected(!$record->is_active)>Nonaktif</option>
                            </select>
                        </label>
                        <x-primary-button>Simpan</x-primary-button>
                    </form>
                @endforeach
            </section>
        @endforeach
    </div>
</x-app-layout>
