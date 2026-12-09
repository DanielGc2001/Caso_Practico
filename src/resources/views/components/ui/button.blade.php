@props(['variant' => 'primary', 'href' => null])

@php
    $classes = match ($variant) {
        'primary' => 'bg-blue-600 text-white hover:bg-blue-700',
        'soft' => 'bg-blue-50 text-blue-700 hover:bg-blue-100',
        'danger' => 'bg-red-50 text-red-700 hover:bg-red-100',
        'ghost' => 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-50',
    };
    $base = "inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl text-sm font-semibold transition focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-1 disabled:opacity-50 {$classes}";
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $base]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'submit', 'class' => $base]) }}>{{ $slot }}</button>
@endif
