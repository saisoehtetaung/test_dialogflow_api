<x-layouts.app>
    <div class="min-h-screen bg-gray-50 dark:bg-gray-950">
        {{-- Top navigation --}}
        <header class="sticky top-0 z-20 border-b border-gray-200 bg-white/80 backdrop-blur dark:border-gray-800 dark:bg-gray-900/80">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4 lg:px-8">
                <a href="{{ route('home') }}" class="flex items-center gap-2 text-lg font-semibold tracking-tight">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-indigo-500 to-indigo-700 text-sm font-bold text-white shadow-sm">
                        {{ substr(config('app.name', 'L'), 0, 1) }}
                    </span>
                    {{ config('app.name', 'Laravel') }}
                </a>
                <nav class="flex items-center gap-1 text-sm sm:gap-2">
                    <a href="{{ route('home') }}"
                       class="rounded-md px-3 py-2 font-medium {{ request()->routeIs('home') ? 'bg-gray-100 text-gray-900 dark:bg-gray-800 dark:text-white' : 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800' }}">
                        Events
                    </a>
                    <a href="{{ route('admin.form-fields.index') }}"
                       class="rounded-md px-3 py-2 font-medium {{ request()->routeIs('admin.form-fields.*') ? 'bg-gray-100 text-gray-900 dark:bg-gray-800 dark:text-white' : 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800' }}">
                        Form Fields
                    </a>
                    <a href="{{ route('register.show') }}" target="_blank" rel="noopener noreferrer"
                       class="rounded-md bg-indigo-600 px-3 py-2 font-semibold text-white shadow-sm hover:bg-indigo-500">
                        Public form ↗
                    </a>
                    <x-partials.theme-toggle class="ml-1" />
                </nav>
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-8 lg:px-8">
            {{-- Stats --}}
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @php
                    $cards = [
                        ['label' => 'Events', 'value' => $stats['events']],
                        ['label' => 'Booths', 'value' => $stats['booths']],
                        ['label' => 'Form Fields', 'value' => $stats['fields'].' ('.$stats['active_fields'].' active)'],
                        ['label' => 'Submissions', 'value' => $stats['submissions']],
                    ];
                @endphp
                @foreach ($cards as $card)
                    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm transition hover:shadow-md dark:border-gray-800 dark:bg-gray-900">
                        <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ $card['label'] }}</p>
                        <p class="mt-2 text-2xl font-semibold">{{ $card['value'] }}</p>
                    </div>
                @endforeach
            </div>

            {{-- Header + new event --}}
            <div class="mt-10 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight">Events &amp; Booths</h1>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        Manage your events and their booths in one place.
                    </p>
                </div>
                <a href="{{ route('admin.events.create') }}"
                   class="inline-flex items-center rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                    + New event
                </a>
            </div>

            {{-- Events + booths list --}}
            @if ($events->isEmpty())
                <div class="mt-6 rounded-xl border border-dashed border-gray-300 bg-white p-12 text-center dark:border-gray-700 dark:bg-gray-900">
                    <h2 class="text-lg font-semibold">No events yet</h2>
                    <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Get started by creating your first event.</p>
                    <a href="{{ route('admin.events.create') }}"
                       class="mt-4 inline-flex items-center rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                        + New event
                    </a>
                </div>
            @else
                <div class="mt-6 space-y-4">
                    @foreach ($events as $event)
                        <article class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm transition hover:shadow-md dark:border-gray-800 dark:bg-gray-900">
                            <header class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 px-5 py-4 dark:border-gray-800">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <h3 class="text-lg font-semibold">{{ $event->name }}</h3>
                                        <span class="inline-flex rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-200">
                                            {{ $event->status->label() }}
                                        </span>
                                    </div>
                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                        @if ($event->location) {{ $event->location }} · @endif
                                        @if ($event->starts_at) {{ $event->starts_at->format('M j, Y') }} @endif
                                        @if ($event->ends_at) → {{ $event->ends_at->format('M j, Y') }} @endif
                                        · {{ $event->booths_count }} {{ Str::plural('booth', $event->booths_count) }}
                                    </p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('admin.events.edit', $event) }}"
                                       class="rounded-md border border-gray-300 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
                                        Edit event
                                    </a>
                                    <a href="{{ route('admin.booths.create') }}?event_id={{ $event->id }}"
                                       class="rounded-md bg-indigo-600 px-3 py-1.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                                        + Booth
                                    </a>
                                    <form method="POST" action="{{ route('admin.events.destroy', $event) }}"
                                          onsubmit="return confirm('Delete event {{ $event->name }} and all its booths?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-md border border-red-200 px-3 py-1.5 text-sm font-medium text-red-600 hover:bg-red-50 dark:border-red-900 dark:hover:bg-red-950">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </header>

                            <details class="group" @if ($event->booths->isNotEmpty()) open @endif>
                                <summary class="flex cursor-pointer list-none items-center justify-between border-b border-gray-200 bg-gray-50 px-5 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-200 dark:hover:bg-gray-900">
                                    <span>Booths ({{ $event->booths_count }})</span>
                                    <svg class="h-4 w-4 transition-transform group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </summary>
                                @if ($event->booths->isEmpty())
                                    <p class="px-5 py-6 text-sm text-gray-500">No booths yet. Add the first one.</p>
                                @else
                                    <ul class="divide-y divide-gray-200 dark:divide-gray-800">
                                        @foreach ($event->booths as $booth)
                                            <li class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                                                <div>
                                                    <p class="font-medium">{{ $booth->name }}</p>
                                                    <p class="text-xs text-gray-500">
                                                        <span class="font-mono">{{ $booth->code }}</span> · {{ $booth->status->label() }}
                                                    </p>
                                                </div>
                                                <div class="flex items-center gap-3">
                                                    <a href="{{ route('admin.booths.edit', $booth) }}" class="text-indigo-600 hover:underline">Edit</a>
                                                    <form method="POST" action="{{ route('admin.booths.destroy', $booth) }}"
                                                          onsubmit="return confirm('Delete booth {{ $booth->name }}?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="text-red-600 hover:underline">Delete</button>
                                                    </form>
                                                </div>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </details>
                        </article>
                    @endforeach
                </div>
            @endif

            {{-- Public form CTA --}}
            <div class="mt-12 rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-semibold">Public registration form</h2>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                            This is the form your attendees see. The fields on it are driven by
                            <a href="{{ route('admin.form-fields.index') }}" class="font-medium text-indigo-600 hover:underline">Form Fields</a>.
                        </p>
                    </div>
                    <a href="{{ route('register.show') }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                        Open public form ↗
                    </a>
                </div>
            </div>
        </main>
    </div>
</x-layouts.app>
