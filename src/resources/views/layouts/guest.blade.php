<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Reservia</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-slate-800 antialiased">
        @php $hotel = app(\App\Tenancy\TenantManager::class)->tenant(); @endphp
        <div class="min-h-screen flex flex-col justify-center items-center px-4 py-10 bg-[#f4f7fe]">
            <a href="/" class="flex items-center gap-3">
                <x-application-logo class="w-12 h-12" />
                <span class="text-2xl font-bold text-slate-900">Reservia</span>
            </a>
            @if ($hotel)
                <span class="mt-3 px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-sm font-medium border border-blue-100">{{ $hotel->name }}</span>
            @endif

            <div class="w-full sm:max-w-md mt-6 px-6 py-6 bg-white rounded-2xl border border-slate-200/70 shadow-[0_2px_8px_rgba(15,23,42,0.05)]">
                {{ $slot }}
            </div>
        </div>
        @livewireScriptConfig
    </body>
</html>
