{{-- Tabla de reservas del huésped (panel y "Mis reservas"). --}}
<div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500 border-b border-slate-200">
                <th class="py-2.5 px-2">Reserva</th>
                <th class="py-2.5 px-2">Habitaciones</th>
                <th class="py-2.5 px-2">Estadía</th>
                <th class="py-2.5 px-2 text-right">Total</th>
                <th class="py-2.5 px-2">Estado</th>
                @if ($withActions)
                    <th class="py-2.5 px-2"></th>
                @endif
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($reservations as $reservation)
                @php $expiresAt = $reservation->pendingExpiresAt(); @endphp
                <tr class="align-top">
                    <td class="py-3 px-2">
                        <div class="font-semibold text-blue-700">{{ $reservation->code }}</div>
                        <div class="text-xs text-slate-500">{{ $reservation->created_at->format('d/m/Y H:i') }}</div>
                    </td>
                    <td class="py-3 px-2">
                        @foreach ($reservation->stays as $stay)
                            <div>Hab. {{ $stay->room->number }} · {{ $stay->roomType->name }}</div>
                        @endforeach
                    </td>
                    <td class="py-3 px-2 whitespace-nowrap">
                        {{ $reservation->check_in->format('d/m') }} → {{ $reservation->check_out->format('d/m/Y') }}
                        <div class="text-xs text-slate-500">{{ $reservation->nights }} noches · {{ $reservation->guests }} huésp.</div>
                    </td>
                    <td class="py-3 px-2 text-right font-semibold">${{ $reservation->total }}</td>
                    <td class="py-3 px-2">
                        <x-ui.status-badge :status="$reservation->status" />
                        @if ($expiresAt)
                            @php $left = (int) ceil(now()->diffInMinutes($expiresAt, false)); @endphp
                            <div class="mt-1 text-xs {{ $left > 0 ? 'text-amber-700' : 'text-red-600' }}">
                                {{ $left > 0 ? "vence en {$left} min" : 'vencida: se liberará pronto' }}
                            </div>
                        @endif
                    </td>
                    @if ($withActions)
                        <td class="py-3 px-2">
                            <div class="flex flex-wrap justify-end gap-2">
                                @if ($reservation->status === \App\Enums\ReservationStatus::Pendiente)
                                    <form method="POST" action="{{ route('reservations.pay', $reservation) }}">
                                        @csrf
                                        <x-ui.button>Pagar</x-ui.button>
                                    </form>
                                @endif
                                @can('updateStatus', [$reservation, \App\Enums\ReservationStatus::Cancelada])
                                    @if ($reservation->status->canTransitionTo(\App\Enums\ReservationStatus::Cancelada))
                                        <form method="POST" action="{{ route('reservations.status', $reservation) }}"
                                              onsubmit="return confirm('¿Cancelar la reserva {{ $reservation->code }}? Las habitaciones quedarán libres.')">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="status" value="cancelada">
                                            <x-ui.button variant="danger">Cancelar</x-ui.button>
                                        </form>
                                    @endif
                                @endcan
                            </div>
                        </td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $withActions ? 6 : 5 }}" class="py-8 text-center text-slate-500">
                        Todavía no tienes reservas. <a href="{{ route('rooms.index') }}" class="text-blue-700 font-medium hover:underline">Reserva tu primera habitación</a>.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
