@php
    $user = Auth::user();
    $hotel = app(\App\Tenancy\TenantManager::class)->tenant() ?? $user?->tenant;
    $roleLabel = match ($user?->role?->value) {
        'admin' => 'Administrador',
        'recepcionista' => 'Recepción',
        default => 'Huésped',
    };
    $links = [
        ['route' => 'dashboard', 'match' => 'dashboard', 'label' => 'Panel', 'icon' => 'M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10'],
        ['route' => 'rooms.index', 'match' => 'rooms.*', 'label' => 'Habitaciones', 'icon' => 'M3 18v-6a2 2 0 012-2h14a2 2 0 012 2v6M3 18h18M3 18v2m18-2v2M7 10V7a2 2 0 012-2h6a2 2 0 012 2v3'],
        ['route' => 'reservations.index', 'match' => 'reservations.*', 'label' => $user?->isStaff() ? 'Tablero de reservas' : 'Mis reservas', 'icon' => 'M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v14a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z'],
    ];
    if ($user?->isStaff()) {
        $links[] = ['route' => 'projects.index', 'match' => 'projects.*', 'label' => 'Proyectos internos', 'icon' => 'M9 17v-6h6v6M4 21h16V7l-8-4-8 4v14z'];
    }
    $links[] = ['route' => 'profile.edit', 'match' => 'profile.*', 'label' => 'Mi perfil', 'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'];
@endphp

{{-- Barra superior --}}
<header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-slate-200">
    <div class="flex items-center justify-between h-16 px-4">
        <div class="flex items-center gap-3">
            <button type="button" @click="menu = true" aria-label="Abrir menú"
                    class="inline-flex items-center justify-center w-10 h-10 rounded-xl border border-slate-200 text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-500">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2">
                <x-application-logo class="w-9 h-9" />
                <span class="text-lg font-bold text-slate-900">Reservia</span>
            </a>
        </div>
        @if ($hotel)
            <span class="px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-sm font-medium border border-blue-100">{{ $hotel->name }}</span>
        @endif
    </div>
</header>

{{-- Menú lateral --}}
<div x-show="menu" x-cloak class="fixed inset-0 z-40" role="dialog" aria-modal="true">
    <div x-show="menu" x-transition.opacity class="absolute inset-0 bg-slate-900/30" @click="menu = false"></div>

    <aside x-show="menu"
           x-transition:enter="transition ease-out duration-200" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
           x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
           class="absolute inset-y-0 left-0 w-72 bg-white shadow-xl flex flex-col">
        <div class="flex items-center justify-between h-16 px-4 border-b border-slate-100">
            <div class="flex items-center gap-2">
                <x-application-logo class="w-8 h-8" />
                <span class="font-bold text-slate-900">Reservia</span>
            </div>
            <button type="button" @click="menu = false" aria-label="Cerrar menú" class="w-9 h-9 rounded-lg text-slate-500 hover:bg-slate-100">✕</button>
        </div>

        <div class="px-4 py-4 border-b border-slate-100">
            <div class="font-semibold text-slate-900">{{ $user?->name }}</div>
            <div class="text-sm text-slate-500">{{ $user?->email }}</div>
            <span class="inline-block mt-2 px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-xs font-semibold">{{ $roleLabel }}</span>
        </div>

        <nav class="flex-1 px-3 py-3 space-y-1">
            @foreach ($links as $link)
                @php $active = request()->routeIs($link['match']); @endphp
                <a href="{{ route($link['route']) }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium {{ $active ? 'bg-blue-50 text-blue-700' : 'text-slate-700 hover:bg-slate-50' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $link['icon'] }}"/></svg>
                    {{ $link['label'] }}
                </a>
            @endforeach
        </nav>

        <form method="POST" action="{{ route('logout') }}" class="p-3 border-t border-slate-100">
            @csrf
            <button type="submit" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium text-red-600 hover:bg-red-50">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17l5-5-5-5M20 12H9M12 21H5a1 1 0 01-1-1V4a1 1 0 011-1h7"/></svg>
                Cerrar sesión
            </button>
        </form>
    </aside>
</div>
