@props([
    'title' => null,
    'badge' => null,
])

<section {{ $attributes->merge(['class' => 'overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900']) }}>
    @if ($title || $badge)
        <header class="flex items-center justify-between border-b border-gray-100 px-5 py-3 dark:border-gray-800">
            @if ($title)
                <h4 class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ $title }}</h4>
            @endif
            @if ($badge)
                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                    {{ $badge }}
                </span>
            @endif
        </header>
    @endif
    <div class="px-5 py-4 text-sm">
        {{ $slot }}
    </div>
</section>
