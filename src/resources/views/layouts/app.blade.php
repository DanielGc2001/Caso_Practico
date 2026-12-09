<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title.' · ' : '' }}Reservia</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-slate-800">
        <div class="min-h-screen bg-[#f4f7fe]" x-data="{ menu: false }" @keydown.escape.window="menu = false">
            @include('layouts.navigation')

            <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
                @isset($header)
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h1 class="text-2xl font-bold text-slate-900">{{ $header }}</h1>
                        @isset($actions)
                            <div class="flex flex-wrap gap-2">{{ $actions }}</div>
                        @endisset
                    </div>
                @endisset

                <x-ui.flash />

                {{ $slot }}
            </main>
        </div>
        @livewireScriptConfig
    </body>
</html>
