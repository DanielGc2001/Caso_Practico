@props(['label', 'value', 'hint' => null])

<div class="bg-white rounded-2xl border border-slate-200/70 shadow-[0_2px_8px_rgba(15,23,42,0.05)] px-5 py-4">
    <div class="text-sm text-slate-500">{{ $label }}</div>
    <div class="mt-1 text-2xl font-bold text-slate-900">{{ $value }}</div>
    @if ($hint)
        <div class="mt-0.5 text-xs text-slate-500">{{ $hint }}</div>
    @endif
</div>
