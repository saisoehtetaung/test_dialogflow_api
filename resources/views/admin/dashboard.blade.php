<x-layouts.admin title="Dashboard">
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @php
            $cards = [
                ['label' => 'Events', 'value' => $stats['events'], 'href' => route('admin.events.index')],
                ['label' => 'Booths', 'value' => $stats['booths'], 'href' => route('admin.booths.index')],
                ['label' => 'Form Fields', 'value' => $stats['fields'].' ('.$stats['active_fields'].' active)', 'href' => route('admin.form-fields.index')],
                ['label' => 'Submissions', 'value' => $stats['submissions'], 'href' => route('admin.submissions.index')],
            ];
        @endphp
        @foreach ($cards as $card)
            <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ $card['label'] }}</p>
                <p class="mt-2 text-2xl font-semibold">{{ $card['value'] }}</p>
                @if ($card['href'])
                    <a href="{{ $card['href'] }}" class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:underline">Manage →</a>
                @endif
            </div>
        @endforeach
    </div>

    <div class="mt-8">
        <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Recent submissions</h2>
        <div class="mt-3 overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
            @if ($recentSubmissions->isEmpty())
                <p class="px-4 py-6 text-center text-sm text-gray-500">No submissions yet.</p>
            @else
                <ul class="divide-y divide-gray-200 dark:divide-gray-800">
                    @foreach ($recentSubmissions as $submission)
                        <li class="flex items-center justify-between px-4 py-3 text-sm">
                            <div>
                                <p class="font-medium">{{ $submission->data['full_name'] ?? '—' }}</p>
                                <p class="text-xs text-gray-500">{{ $submission->created_at->diffForHumans() }}</p>
                            </div>
                            <a href="{{ route('admin.submissions.interview', $submission) }}"
                               class="text-xs font-medium text-indigo-600 hover:underline">
                                Open →
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</x-layouts.admin>
