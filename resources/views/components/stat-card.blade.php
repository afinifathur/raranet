@props([
    'title',
    'value',
    'subtitle' => null,
    'color' => 'blue', // blue, green, red, amber, slate
    'icon' => null,
])

@php
    $accentClasses = match ($color) {
        'green', 'emerald' => 'text-emerald-600 bg-emerald-50 border-emerald-100',
        'red', 'rose' => 'text-rose-600 bg-rose-50 border-rose-100',
        'amber' => 'text-amber-600 bg-amber-50 border-amber-100',
        'slate' => 'text-slate-600 bg-slate-50 border-slate-100',
        default => 'text-blue-600 bg-blue-50 border-blue-100',
    };
@endphp

<div {{ $attributes->merge(['class' => 'bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs flex flex-col justify-between transition-all hover:border-slate-300']) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-400 truncate">
            {{ $title }}
        </div>
        @if($icon)
            <div class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0 border {{ $accentClasses }}">
                {{ $icon }}
            </div>
        @endif
    </div>

    <div class="mt-3 flex items-baseline justify-between gap-2">
        <div class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 truncate">
            {{ $value }}
        </div>
    </div>

    @if($subtitle)
        <div class="mt-1 text-xs text-slate-500 font-medium truncate">
            {{ $subtitle }}
        </div>
    @endif
</div>
