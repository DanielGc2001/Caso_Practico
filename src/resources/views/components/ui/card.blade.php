@props(['title' => null])

<section {{ $attributes->merge(['class' => 'bg-white rounded-2xl border border-slate-200/70 shadow-[0_2px_8px_rgba(15,23,42,0.05)] p-5']) }}>
    @if ($title)
        <h2 class="text-base font-bold text-slate-900 mb-3">{{ $title }}</h2>
    @endif
    {{ $slot }}
</section>
