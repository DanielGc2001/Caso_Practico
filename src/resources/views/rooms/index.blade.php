@php
    $user = auth()->user();
    $isAdmin = $user->hasRole('admin');
    $palette = ['bg-blue-100', 'bg-lime-100', 'bg-fuchsia-100', 'bg-sky-100', 'bg-amber-100', 'bg-emerald-100', 'bg-rose-100'];

    // "Doble" → "DO", "Vista al mar" → "VM"
    $initials = function (string $name): string {
        $words = array_values(array_filter(explode(' ', $name), fn ($w) => mb_strlen($w) > 2));
        return mb_strtoupper(count($words) > 1
            ? mb_substr($words[0], 0, 1).mb_substr(end($words), 0, 1)
            : mb_substr($name, 0, 2));
    };
@endphp

<x-app-layout>
    <x-slot name="title">Habitaciones</x-slot>
    <x-slot name="header">Habitaciones</x-slot>

    {{-- Agregar tipo (solo admin) --}}
    @if ($isAdmin)
        <x-ui.card x-data="{ open: {{ $errors->hasAny(['code', 'name', 'capacity', 'nightly_rate']) ? 'true' : 'false' }} }">
            <button type="button" @click="open = !open" class="flex items-center gap-2 font-semibold text-slate-800">
                <span x-text="open ? '−' : '+'">+</span> Agregar tipo de habitación
            </button>
            <form x-show="open" x-cloak method="POST" action="{{ route('rooms.types.store') }}" class="mt-4 grid grid-cols-1 sm:grid-cols-5 gap-3 items-end">
                @csrf
                <label class="text-sm">Código
                    <input name="code" value="{{ old('code') }}" required maxlength="20" placeholder="JUN" class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                </label>
                <label class="text-sm sm:col-span-2">Nombre
                    <input name="name" value="{{ old('name') }}" required placeholder="Junior Suite" class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                </label>
                <label class="text-sm">Capacidad
                    <input name="capacity" type="number" min="1" max="20" value="{{ old('capacity', 2) }}" required class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                </label>
                <label class="text-sm">Tarifa por noche ($)
                    <input name="nightly_rate" type="number" step="0.01" min="0" value="{{ old('nightly_rate') }}" required class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                </label>
                <div class="sm:col-span-5"><x-ui.button>Guardar tipo</x-ui.button></div>
            </form>
        </x-ui.card>
    @endif

    {{-- Fechas de la estadía --}}
    <form method="GET" action="{{ route('rooms.index') }}" class="flex flex-wrap items-end gap-3">
        <label class="text-sm text-slate-600">Llegada
            <input type="date" name="check_in" value="{{ $checkIn }}" min="{{ today()->toDateString() }}" class="mt-1 block rounded-xl border-slate-300 text-sm">
        </label>
        <label class="text-sm text-slate-600">Salida
            <input type="date" name="check_out" value="{{ $checkOut }}" class="mt-1 block rounded-xl border-slate-300 text-sm">
        </label>
        <x-ui.button variant="soft">Ver disponibilidad</x-ui.button>
        @if ($nights)
            <span class="self-center text-sm text-slate-500">
                {{ $nights }} {{ $nights === 1 ? 'noche' : 'noches' }}:
                {{ \Carbon\Carbon::parse($checkIn)->format('d/m') }} → {{ \Carbon\Carbon::parse($checkOut)->format('d/m/Y') }}
            </span>
        @endif
    </form>

    @if ($availabilityError)
        <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ $availabilityError }}</div>
    @endif

    {{-- Tarjetas por tipo de habitación --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @forelse ($types as $i => $type)
            @php
                $info = $availability->get($type->id);
                $free = $info['available_rooms'] ?? 0;
            @endphp
            <article class="bg-white rounded-2xl border border-slate-200/70 shadow-[0_2px_8px_rgba(15,23,42,0.05)] overflow-hidden flex flex-col {{ $type->is_active ? '' : 'opacity-70' }}"
                     x-data="{ edit: false }">
                <div class="h-28 flex items-center justify-center {{ $palette[$i % count($palette)] }}">
                    <span class="text-4xl font-extrabold tracking-tight text-slate-500/80">{{ $initials($type->name) }}</span>
                </div>

                <div class="p-4 flex flex-col gap-2 flex-1">
                    <div>
                        <h3 class="font-bold text-slate-900">{{ $type->name }}</h3>
                        <div class="text-sm text-slate-500">Hasta {{ $type->capacity }} {{ $type->capacity === 1 ? 'persona' : 'personas' }}</div>
                    </div>
                    <div class="text-lg font-bold text-slate-900">${{ $type->nightly_rate }} <span class="text-sm font-normal text-slate-500">/ noche</span></div>

                    @if (! $type->is_active)
                        <span class="self-start px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-xs font-semibold">No se ofrece para reservar</span>
                    @elseif ($info)
                        <div class="text-sm">
                            <span class="{{ $free > 0 ? 'text-green-700' : 'text-red-600' }} font-medium">
                                {{ $free > 0 ? "{$free} de {$info['total_rooms']} libres" : 'Sin disponibilidad' }}
                            </span>
                            <span class="text-slate-500">· estadía ${{ $info['stay_subtotal'] }}</span>
                        </div>
                    @endif

                    {{-- Huésped: reservar desde la tarjeta --}}
                    @if (! $user->isStaff() && $type->is_active && $free > 0)
                        <form method="POST" action="{{ route('reservations.store') }}" class="mt-auto pt-2 flex items-end gap-2">
                            @csrf
                            <input type="hidden" name="room_type_id" value="{{ $type->id }}">
                            <input type="hidden" name="check_in" value="{{ $checkIn }}">
                            <input type="hidden" name="check_out" value="{{ $checkOut }}">
                            <label class="text-xs text-slate-500">Hab.
                                <input type="number" name="quantity" value="1" min="1" max="{{ $free }}" class="mt-0.5 w-14 rounded-xl border-slate-300 text-sm">
                            </label>
                            <label class="text-xs text-slate-500">Huésp.
                                <input type="number" name="guests" value="{{ $type->capacity }}" min="1" class="mt-0.5 w-14 rounded-xl border-slate-300 text-sm">
                            </label>
                            <x-ui.button>Reservar</x-ui.button>
                        </form>
                    @endif

                    {{-- Personal: habitaciones físicas --}}
                    @if ($user->isStaff())
                        <div class="mt-auto pt-2">
                            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1.5">Habitaciones</div>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($type->rooms as $room)
                                    @if ($isAdmin)
                                        <form method="POST" action="{{ route('rooms.toggle', $room) }}">
                                            @csrf @method('PATCH')
                                            <button type="submit"
                                                    title="{{ $room->is_active ? 'Poner en mantenimiento' : 'Volver a ofrecer' }}"
                                                    class="px-2 py-0.5 rounded-lg text-xs font-semibold border {{ $room->is_active ? 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50' : 'bg-slate-100 border-slate-200 text-slate-400 line-through' }}">
                                                {{ $room->number }}
                                            </button>
                                        </form>
                                    @else
                                        <span class="px-2 py-0.5 rounded-lg text-xs font-semibold border {{ $room->is_active ? 'bg-white border-slate-200 text-slate-700' : 'bg-slate-100 border-slate-200 text-slate-400 line-through' }}">{{ $room->number }}</span>
                                    @endif
                                @endforeach
                            </div>
                            @if ($isAdmin)
                                <p class="mt-1 text-[11px] text-slate-400">Clic en un número para ponerlo o sacarlo de mantenimiento.</p>
                            @endif
                        </div>
                    @endif

                    {{-- Admin: editar tipo y agregar habitación --}}
                    @if ($isAdmin)
                        <x-ui.button type="button" variant="soft" class="self-start" x-on:click="edit = !edit">
                            <span x-text="edit ? 'Cerrar' : 'Editar'">Editar</span>
                        </x-ui.button>
                        <div x-show="edit" x-cloak class="space-y-3 border-t border-slate-100 pt-3">
                            <form method="POST" action="{{ route('rooms.types.update', $type) }}" class="space-y-2">
                                @csrf @method('PUT')
                                <input type="hidden" name="code" value="{{ $type->code }}">
                                <label class="block text-xs text-slate-500">Nombre
                                    <input name="name" value="{{ $type->name }}" required class="mt-0.5 w-full rounded-xl border-slate-300 text-sm">
                                </label>
                                <div class="flex gap-2">
                                    <label class="block text-xs text-slate-500">Tarifa
                                        <input name="nightly_rate" type="number" step="0.01" min="0" value="{{ $type->nightly_rate }}" required class="mt-0.5 w-full rounded-xl border-slate-300 text-sm">
                                    </label>
                                    <label class="block text-xs text-slate-500">Capacidad
                                        <input name="capacity" type="number" min="1" max="20" value="{{ $type->capacity }}" required class="mt-0.5 w-full rounded-xl border-slate-300 text-sm">
                                    </label>
                                </div>
                                <label class="flex items-center gap-2 text-xs text-slate-600">
                                    <input type="checkbox" name="is_active" value="1" @checked($type->is_active) class="rounded border-slate-300 text-blue-600">
                                    Se ofrece para reservar
                                </label>
                                <x-ui.button>Guardar cambios</x-ui.button>
                            </form>
                            <form method="POST" action="{{ route('rooms.store', $type) }}" class="flex items-end gap-2">
                                @csrf
                                <label class="block text-xs text-slate-500">Nueva hab. N.º
                                    <input name="number" required maxlength="10" class="mt-0.5 w-24 rounded-xl border-slate-300 text-sm">
                                </label>
                                <x-ui.button variant="ghost">Agregar</x-ui.button>
                            </form>
                        </div>
                    @endif
                </div>
            </article>
        @empty
            <p class="col-span-full py-10 text-center text-slate-500">Este hotel aún no tiene tipos de habitación.</p>
        @endforelse
    </div>
</x-app-layout>
