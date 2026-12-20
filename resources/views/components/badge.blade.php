@props([
    'status' => 'default',
    'dot' => true,
    'size' => 'md',
])

@php
    $statusUpper = strtoupper((string) $status);

    $classes = match ($statusUpper) {
        'PAID', 'ACTIVE', 'SUCCESS' => 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
        'OVERDUE', 'INACTIVE', 'DANGER', 'ERROR' => 'bg-rose-50 text-rose-700 border-rose-200/80',
        'PARTIAL', 'WARNING' => 'bg-amber-50 text-amber-800 border-amber-200/80',
        'UNPAID' => 'bg-blue-50 text-blue-700 border-blue-200/80',
        'TRANSFER' => 'bg-purple-50 text-purple-700 border-purple-200/80',
        'CASH' => 'bg-teal-50 text-teal-700 border-teal-200/80',
        default => 'bg-slate-50 text-slate-700 border-slate-200/80',
    };

    $dotColor = match ($statusUpper) {
        'PAID', 'ACTIVE', 'SUCCESS' => 'bg-emerald-500',
        'OVERDUE', 'INACTIVE', 'DANGER', 'ERROR' => 'bg-rose-500',
        'PARTIAL', 'WARNING' => 'bg-amber-500',
        'UNPAID' => 'bg-blue-500',
        'TRANSFER' => 'bg-purple-500',
        'CASH' => 'bg-teal-500',
        default => 'bg-slate-400',
    };

    $label = match ($statusUpper) {
        'ACTIVE' => 'Aktif',
        'INACTIVE' => 'Nonaktif',
        'PAID' => 'Lunas',
        'UNPAID' => 'Belum Bayar',
        'PARTIAL' => 'Sebagian',
        'OVERDUE' => 'Terlambat',
        'CASH' => 'Tunai',
        'TRANSFER' => 'Transfer',
        default => (string) $slot ?: $status,
    };

    $sizeClasses = match ($size) {
        'sm' => 'px-2 py-0.5 text-[11px]',
        'lg' => 'px-3 py-1 text-sm',
        default => 'px-2.5 py-1 text-xs',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 font-semibold rounded-full border shadow-2xs {$classes} {$sizeClasses}"]) }}>
    @if($dot)
        <span class="w-1.5 h-1.5 rounded-full {{ $dotColor }} shrink-0"></span>
    @endif
    <span>{{ $slot->isNotEmpty() ? $slot : $label }}</span>
</span>
