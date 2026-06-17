@props(['icon' => '', 'color' => 'emerald'])

@php
    [$tile, $ring] = match ($color) {
        'amber' => ['bg-amber-100 text-amber-700', 'ring-amber-200'],
        'sky' => ['bg-sky-100 text-sky-700', 'ring-sky-200'],
        'rose' => ['bg-rose-100 text-rose-700', 'ring-rose-200'],
        'lime' => ['bg-lime-100 text-lime-700', 'ring-lime-200'],
        'violet' => ['bg-violet-100 text-violet-700', 'ring-violet-200'],
        'stone' => ['bg-stone-200 text-stone-700', 'ring-stone-300'],
        default => ['bg-emerald-100 text-emerald-700', 'ring-emerald-200'],
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center justify-center rounded-lg ring-1 $tile $ring"]) }}>
    {{ $icon }}
</span>
