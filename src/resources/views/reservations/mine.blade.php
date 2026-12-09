<x-app-layout>
    <x-slot name="title">Mis reservas</x-slot>
    <x-slot name="header">Mis reservas</x-slot>
    <x-slot name="actions">
        <x-ui.button :href="route('rooms.index')">Reservar habitación</x-ui.button>
    </x-slot>

    <x-ui.card>
        @include('reservations.partials.guest-table', ['reservations' => $reservations, 'withActions' => true])
        <div class="mt-4">{{ $reservations->links() }}</div>
    </x-ui.card>

    <p class="text-xs text-slate-500">
        Una reserva pendiente aparta las habitaciones durante {{ config('reservations.pending_ttl_minutes') }} minutos.
        Si no se paga en ese tiempo, se cancela sola y las habitaciones vuelven a estar disponibles.
        Puedes cancelar tus reservas hasta antes del check-in.
    </p>
</x-app-layout>
