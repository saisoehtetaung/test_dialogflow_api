<x-layouts.admin :title="$booth->name">
    <div class="mb-6 flex items-start justify-between gap-4">
        <div>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                <span class="font-medium">Event:</span>
                <a href="{{ route('admin.events.show', $booth->event) }}" class="text-indigo-600 hover:underline">{{ $booth->event->name }}</a>
            </p>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                <span class="font-medium">Code:</span> <span class="font-mono">{{ $booth->code }}</span>
            </p>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                <span class="font-medium">Status:</span> {{ $booth->status->label() }}
            </p>
        </div>
        <a href="{{ route('admin.booths.edit', $booth) }}"
           class="rounded-md border border-gray-300 px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
            Edit
        </a>
    </div>

    @if ($booth->description)
        <div class="prose prose-sm max-w-none text-gray-700 dark:text-gray-300">
            {!! nl2br(e($booth->description)) !!}
        </div>
    @endif
</x-layouts.admin>
