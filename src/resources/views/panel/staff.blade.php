<x-app-layout>
    <x-slot name="title">Panel</x-slot>
    <x-slot name="header">Panel del hotel</x-slot>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-ui.stat label="Ingresos confirmados" :value="'$'.number_format($revenue, 2)" />
        <x-ui.stat label="Huéspedes alojados" :value="$inHouse" hint="reservas en curso" />
        <x-ui.stat label="Llegadas por registrar" :value="$arrivalsCount" hint="check-in pendiente hoy" />
        <x-ui.stat label="Ocupación esta noche" :value="$occupancy.'%'" :hint="$occupiedRooms.' de '.$activeRooms.' habitaciones'" />
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <x-ui.card title="Reservas por estado">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500 border-b border-slate-200">
                        <th class="py-2.5 px-2">Estado</th>
                        <th class="py-2.5 px-2 text-right">Reservas</th>
                        <th class="py-2.5 px-2 text-right">Importe</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($byStatus as $row)
                        <tr>
                            <td class="py-3 px-2"><x-ui.status-badge :status="$row['status']" /></td>
                            <td class="py-3 px-2 text-right">{{ $row['reservations'] }}</td>
                            <td class="py-3 px-2 text-right">${{ number_format($row['amount'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-ui.card>

        <x-ui.card title="Agenda de hoy">
            <div class="space-y-5">
                <div>
                    <div class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-2">Llegadas · por hacer check-in</div>
                    @forelse ($arrivals as $reservation)
                        <div class="flex items-center justify-between gap-3 py-2 border-b border-slate-100 last:border-0">
                            <div>
                                <div class="font-semibold text-blue-700">{{ $reservation->code }} <span class="font-normal text-slate-500">· {{ $reservation->user->name }}</span></div>
                                <div class="text-sm text-slate-600">{{ $reservation->roomsSummary() }}</div>
                            </div>
                            <span class="text-xs text-slate-500 whitespace-nowrap">{{ $reservation->nights }} noches</span>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">No hay llegadas pendientes.</p>
                    @endforelse
                </div>
                <div>
                    <div class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-2">Salidas · por hacer check-out</div>
                    @forelse ($departures as $reservation)
                        <div class="flex items-center justify-between gap-3 py-2 border-b border-slate-100 last:border-0">
                            <div>
                                <div class="font-semibold text-blue-700">{{ $reservation->code }} <span class="font-normal text-slate-500">· {{ $reservation->user->name }}</span></div>
                                <div class="text-sm text-slate-600">{{ $reservation->roomsSummary() }}</div>
                            </div>
                            <span class="text-xs text-slate-500 whitespace-nowrap">salida {{ $reservation->check_out->format('d/m') }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">No hay salidas pendientes.</p>
                    @endforelse
                </div>
                <x-ui.button variant="soft" :href="route('reservations.index')">Ir al tablero de reservas →</x-ui.button>
            </div>
        </x-ui.card>
    </div>

    <x-ui.card title="Ocupación de esta noche por tipo de habitación">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500 border-b border-slate-200">
                    <th class="py-2.5 px-2">Tipo</th>
                    <th class="py-2.5 px-2 w-1/2">Ocupación</th>
                    <th class="py-2.5 px-2 text-right">Ocupadas</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($occupancyByType as $row)
                    @php $pct = $row['total'] > 0 ? round($row['occupied'] * 100 / $row['total']) : 0; @endphp
                    <tr>
                        <td class="py-3 px-2 font-medium">{{ $row['name'] }}</td>
                        <td class="py-3 px-2">
                            <div class="h-2.5 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full {{ $pct >= 80 ? 'bg-amber-500' : 'bg-blue-500' }}" style="width: {{ $pct }}%"></div>
                            </div>
                        </td>
                        <td class="py-3 px-2 text-right whitespace-nowrap">{{ $row['occupied'] }} de {{ $row['total'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="py-6 text-center text-slate-500">Aún no hay tipos de habitación.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-ui.card>
</x-app-layout>
