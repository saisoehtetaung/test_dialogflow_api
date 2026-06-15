@props([
    'label',
    'value',
    'tone' => null,  // high | medium | low | null
])

@php
    $toneClasses = match ($tone) {
        'high'   => 'text-emerald-700 dark:text-emerald-300',
        'medium' => 'text-amber-700 dark:text-amber-300',
        'low'    => 'text-rose-700 dark:text-rose-300',
        default  => 'text-gray-900 dark:text-white',
    };
@endphp

<div class="rounded-lg bg-gray-50 px-3 py-2 dark:bg-gray-800/50">
    <dt class="text-[10px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ $label }}</dt>
    <dd class="mt-0.5 text-base font-semibold tabular-nums {{ $toneClasses }}">{{ $value }}</dd>
</div>
