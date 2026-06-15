@props([
    'label',
    'value' => null,
])

<div class="flex items-start justify-between gap-3 py-2 first:pt-0 last:pb-0">
    <dt class="shrink-0 text-xs font-medium text-gray-500 dark:text-gray-400">{{ $label }}</dt>
    <dd class="min-w-0 text-right text-sm text-gray-900 dark:text-gray-100">
        @if ($value !== null && trim((string) $value) !== '')
            <span class="break-words">{{ $value }}</span>
        @else
            {{ $slot }}
        @endif
    </dd>
</div>
