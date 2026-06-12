<x-layouts.admin :title="$event->name">
    <div class="mb-6 flex items-start justify-between gap-4">
        <div>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                <span class="font-medium">Slug:</span> {{ $event->slug }}
            </p>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                <span class="font-medium">Location:</span> {{ $event->location ?? '—' }}
            </p>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                <span class="font-medium">Dates:</span>
                {{ optional($event->starts_at)->format('M j, Y H:i') ?? '—' }}
                →
                {{ optional($event->ends_at)->format('M j, Y H:i') ?? '—' }}
            </p>
        </div>
        <a href="{{ route('admin.events.edit', $event) }}"
           class="rounded-md border border-gray-300 px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
            Edit
        </a>
    </div>

    @if ($event->description)
        <div class="prose prose-sm mb-6 max-w-none text-gray-700 dark:text-gray-300">
            {!! nl2br(e($event->description)) !!}
        </div>
    @endif

    <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Booths</h2>
    <div class="mt-3 overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
        @if ($event->booths->isEmpty())
            <p class="px-4 py-6 text-center text-sm text-gray-500">No booths for this event yet.</p>
        @else
            <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-800">
                <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500 dark:bg-gray-950 dark:text-gray-400">
                    <tr>
                        <th class="px-4 py-3">Code</th>
                        <th class="px-4 py-3">Name</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                    @foreach ($event->booths as $booth)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs">{{ $booth->code }}</td>
                            <td class="px-4 py-3">{{ $booth->name }}</td>
                            <td class="px-4 py-3">{{ $booth->status->label() }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('admin.booths.edit', $booth) }}" class="text-indigo-600 hover:underline">Edit</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</x-layouts.admin>
