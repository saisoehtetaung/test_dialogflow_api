<x-layouts.admin title="Booths">
    <div class="mb-4 flex items-center justify-between">
        <p class="text-sm text-gray-600 dark:text-gray-400">Booths belong to an event.</p>
        <a href="{{ route('admin.booths.create') }}"
           class="inline-flex items-center rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
            New booth
        </a>
    </div>

    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
        <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-800">
            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500 dark:bg-gray-950 dark:text-gray-400">
                <tr>
                    <th class="px-4 py-3">Event</th>
                    <th class="px-4 py-3">Code</th>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                @forelse ($booths as $booth)
                    <tr>
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.events.show', $booth->event) }}" class="text-gray-700 hover:underline dark:text-gray-200">
                                {{ $booth->event->name }}
                            </a>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $booth->code }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.booths.show', $booth) }}" class="font-medium hover:underline">{{ $booth->name }}</a>
                        </td>
                        <td class="px-4 py-3">{{ $booth->status->label() }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.booths.edit', $booth) }}" class="text-indigo-600 hover:underline">Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-gray-500">No booths yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="border-t border-gray-200 px-4 py-3 dark:border-gray-800">
            {{ $booths->links() }}
        </div>
    </div>
</x-layouts.admin>
