@php
    use App\Enums\ReservationStatus;

    $columnTitles = [
        'pendiente' => 'Pendiente de pago',
        'confirmada' => 'Confirmada',
        'en_curso' => 'En curso',
        'finalizada' => 'Finalizada',
    ];

    // Texto corto a la derecha del total en cada tarjeta.
    $hint = function ($r) {
        $today = today();
        return match ($r->status) {
            ReservationStatus::Pendiente => (function () use ($r) {
                $left = (int) ceil(now()->diffInMinutes($r->pendingExpiresAt(), false));
                return $left > 0 ? ["vence en {$left} min", 'text-amber-700'] : ['vencida', 'text-red-600'];
            })(),
            ReservationStatus::Confirmada => match (true) {
                $r->check_in->isSameDay($today) => ['llega hoy', 'text-blue-700 font-semibold'],
                $r->check_in->lt($today) => ['llegada atrasada', 'text-red-600'],
                default => ['llega en '.(int) $today->diffInDays($r->check_in).' días', 'text-slate-500'],
            },
            ReservationStatus::EnCurso => match (true) {
                $r->check_out->isSameDay($today) => ['sale hoy', 'text-blue-700 font-semibold'],
                $r->check_out->lt($today) => ['salida atrasada', 'text-red-600'],
                default => ['sale el '.$r->check_out->format('d/m'), 'text-slate-500'],
            },
            default => ['salió '.$r->checked_out_at?->format('d/m'), 'text-slate-500'],
        };
    };
@endphp

<x-app-layout>
    <x-slot name="title">Tablero de reservas</x-slot>
    <x-slot name="header">Tablero de reservas</x-slot>
    <x-slot name="actions">
        <form method="POST" action="{{ route('reservations.expire') }}">
            @csrf
            <x-ui.button variant="soft" title="Cancela las reservas pendientes con más de {{ config('reservations.pending_ttl_minutes') }} min sin pago">
                Liberar reservas vencidas
            </x-ui.button>
        </form>
    </x-slot>

    <div class="flex gap-4 overflow-x-auto pb-3 snap-x">
        @foreach ($columns as $status => $reservations)
            <section class="snap-start shrink-0 w-64 rounded-2xl bg-blue-50/70 border border-blue-100/70 p-3 flex flex-col gap-3">
                <header class="flex items-center justify-between px-1">
                    <h2 class="text-xs font-bold uppercase tracking-wide text-slate-600">{{ $columnTitles[$status] }}</h2>
                    <span class="text-xs font-bold text-slate-600">{{ $reservations->count() }}</span>
                </header>

                @forelse ($reservations as $r)
                    @php [$hintText, $hintClass] = $hint($r); @endphp
                    <article class="bg-white rounded-xl border border-slate-200/70 shadow-sm p-3 space-y-2">
                        <div>
                            <div class="text-sm font-semibold text-blue-700">{{ $r->code }}</div>
                            <div class="text-xs text-slate-500">{{ $r->user->name }}</div>
                        </div>
                        <ul class="text-sm text-slate-700 list-disc pl-4">
                            @foreach ($r->stays as $stay)
                                <li>Hab. {{ $stay->room->number }} · {{ $stay->roomType->name }}</li>
                            @endforeach
                        </ul>
                        <div class="text-xs text-slate-500">
                            {{ $r->check_in->format('d/m') }} → {{ $r->check_out->format('d/m') }} · {{ $r->nights }} noches · {{ $r->guests }} huésp.
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-900">${{ $r->total }}</span>
                            <span class="text-xs {{ $hintClass }}">{{ $hintText }}</span>
                        </div>

                        @if (! $r->status->isFinal())
                            <div class="flex flex-wrap gap-2 pt-1">
                                @switch($r->status)
                                    @case(ReservationStatus::Pendiente)
                                        <form method="POST" action="{{ route('reservations.status', $r) }}">
                                            @csrf @method('PUT')
                                            <input type="hidden" name="status" value="confirmada">
                                            <x-ui.button title="Pago en recepción (efectivo o transferencia)">Registrar pago</x-ui.button>
                                        </form>
                                        @break
                                    @case(ReservationStatus::Confirmada)
                                        @if ($r->canCheckInToday())
                                            <form method="POST" action="{{ route('reservations.status', $r) }}">
                                                @csrf @method('PUT')
                                                <input type="hidden" name="status" value="en_curso">
                                                <x-ui.button>Hacer check-in</x-ui.button>
                                            </form>
                                        @else
                                            <span class="self-center text-xs text-slate-500">check-in desde el {{ $r->check_in->format('d/m') }}</span>
                                        @endif
                                        @break
                                    @case(ReservationStatus::EnCurso)
                                        <form method="POST" action="{{ route('reservations.status', $r) }}">
                                            @csrf @method('PUT')
                                            <input type="hidden" name="status" value="finalizada">
                                            <x-ui.button>Hacer check-out</x-ui.button>
                                        </form>
                                        @break
                                @endswitch

                                @if ($r->status->canTransitionTo(ReservationStatus::Cancelada))
                                    <form method="POST" action="{{ route('reservations.status', $r) }}"
                                          onsubmit="return confirm('¿Cancelar la reserva {{ $r->code }}? Las habitaciones quedarán libres.')">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="status" value="cancelada">
                                        <x-ui.button variant="danger">Cancelar</x-ui.button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </article>
                @empty
                    <p class="py-6 text-center text-sm text-slate-500">Sin reservas</p>
                @endforelse
            </section>
        @endforeach
    </div>

    <x-ui.card title="Canceladas (incluye reservas vencidas)">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500 border-b border-slate-200">
                        <th class="py-2.5 px-2">Reserva</th>
                        <th class="py-2.5 px-2">Huésped</th>
                        <th class="py-2.5 px-2">Motivo</th>
                        <th class="py-2.5 px-2 text-right">Total</th>
                        <th class="py-2.5 px-2">Fecha</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($cancelled as $r)
                        <tr>
                            <td class="py-3 px-2 font-semibold text-blue-700">{{ $r->code }}</td>
                            <td class="py-3 px-2">{{ $r->user->name }}</td>
                            <td class="py-3 px-2 text-slate-600">{{ $r->history->last()?->comment ?? '—' }}</td>
                            <td class="py-3 px-2 text-right">${{ $r->total }}</td>
                            <td class="py-3 px-2 whitespace-nowrap">{{ $r->cancelled_at?->format('d/m/Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-slate-500">No hay reservas canceladas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>
</x-app-layout>
