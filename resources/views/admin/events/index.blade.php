<x-layouts.admin title="Events">
    <div class="mb-4 flex items-center justify-between">
        <p class="text-sm text-gray-600 dark:text-gray-400">Manage your events.</p>
        <a href="{{ route('admin.events.create') }}"
           class="inline-flex items-center rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
            New event
        </a>
    </div>

    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
        <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-800">
            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500 dark:bg-gray-950 dark:text-gray-400">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Location</th>
                    <th class="px-4 py-3">Starts</th>
                    <th class="px-4 py-3">Booths</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                @forelse ($events as $event)
                    <tr>
                        <td class="px-4 py-3 font-medium">
                            <a href="{{ route('admin.events.show', $event) }}" class="hover:underline">{{ $event->name }}</a>
                        </td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $event->location ?? '—' }}</td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ optional($event->starts_at)->format('M j, Y') ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $event->booths_count }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-200">
                                {{ $event->status->label() }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.events.edit', $event) }}" class="text-indigo-600 hover:underline">Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-gray-500">No events yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="border-t border-gray-200 px-4 py-3 dark:border-gray-800">
            {{ $events->links() }}
        </div>
    </div>
</x-layouts.admin>
