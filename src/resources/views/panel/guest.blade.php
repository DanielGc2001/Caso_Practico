<x-app-layout>
    <x-slot name="title">Mi panel</x-slot>
    <x-slot name="header">Mi panel</x-slot>
    <x-slot name="actions">
        <x-ui.button :href="route('rooms.index')">Reservar habitación</x-ui.button>
    </x-slot>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-ui.stat label="Total en mis reservas" :value="'$'.number_format($spent, 2)" hint="reservas pagadas" />
        <x-ui.stat label="Próxima llegada"
                   :value="$next ? $next->check_in->format('d/m/Y') : '—'"
                   :hint="$next ? $next->nights.' noches · '.$next->status->label() : 'sin reservas próximas'" />
        <x-ui.stat label="Por pagar" :value="$toPay" hint="reservas pendientes" />
        <x-ui.stat label="Estadías finalizadas" :value="$finished" />
    </div>

    <x-ui.card title="Mis últimas reservas">
        @include('reservations.partials.guest-table', ['reservations' => $latest, 'withActions' => false])
        <a href="{{ route('reservations.index') }}" class="inline-block mt-4 text-sm font-medium text-blue-700 hover:underline">Ver todas mis reservas →</a>
    </x-ui.card>
</x-app-layout>
