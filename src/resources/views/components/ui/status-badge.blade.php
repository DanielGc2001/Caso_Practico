@props(['status'])

@php
    $value = $status instanceof \App\Enums\ReservationStatus ? $status : \App\Enums\ReservationStatus::from($status);
    $classes = match ($value) {
        \App\Enums\ReservationStatus::Pendiente => 'bg-amber-100 text-amber-800',
        \App\Enums\ReservationStatus::Confirmada => 'bg-blue-100 text-blue-800',
        \App\Enums\ReservationStatus::EnCurso => 'bg-violet-100 text-violet-800',
        \App\Enums\ReservationStatus::Finalizada => 'bg-green-100 text-green-800',
        \App\Enums\ReservationStatus::Cancelada => 'bg-red-100 text-red-700',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold whitespace-nowrap {$classes}"]) }}>{{ $value->label() }}</span>
