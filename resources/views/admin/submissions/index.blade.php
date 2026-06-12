<x-layouts.admin title="Submissions">
    <div class="mb-4">
        <p class="text-sm text-gray-600 dark:text-gray-400">
            All public form submissions. Open a submission to read its interview transcript.
        </p>
    </div>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
        <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-800">
            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500 dark:bg-gray-950 dark:text-gray-400">
                <tr>
                    <th class="px-4 py-3">#</th>
                    <th class="px-4 py-3">Submitted</th>
                    <th class="px-4 py-3">Registrant</th>
                    <th class="px-4 py-3">Email</th>
                    <th class="px-4 py-3">Reg. chat</th>
                    <th class="px-4 py-3">Interview</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                @forelse ($submissions as $submission)
                    @php
                        $registrant = $submission->data['full_name'] ?? null;
                        $email = $submission->data['email'] ?? null;
                        $interviewCount = (int) $submission->interview_message_count;
                        $regCount = (int) $submission->registration_message_count;
                        $hasInterview = $interviewCount > 0;
                    @endphp
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs text-gray-500">#{{ $submission->id }}</td>
                        <td class="px-4 py-3 text-gray-700 dark:text-gray-200">
                            <div>{{ $submission->created_at->format('M j, Y') }}</div>
                            <div class="text-xs text-gray-500">{{ $submission->created_at->format('H:i') }}</div>
                        </td>
                        <td class="px-4 py-3 font-medium">{{ $registrant ?? '—' }}</td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $email ?? '—' }}</td>
                        <td class="px-4 py-3">
                            @if ($regCount > 0)
                                <span class="inline-flex items-center gap-1 rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-200">
                                    {{ $regCount }} {{ Str::plural('msg', $regCount) }}
                                </span>
                            @else
                                <span class="text-xs text-gray-400">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if ($hasInterview)
                                <span class="inline-flex items-center gap-1 rounded-full bg-indigo-100 px-2 py-0.5 text-xs font-medium text-indigo-700 dark:bg-indigo-900/60 dark:text-indigo-200">
                                    {{ $interviewCount }} {{ Str::plural('msg', $interviewCount) }}
                                </span>
                            @else
                                <span class="text-xs text-gray-400">Not started</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.submissions.interview', $submission) }}"
                               class="font-medium text-indigo-600 hover:underline dark:text-indigo-400">
                                {{ $hasInterview ? 'View interview' : 'View submission' }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-12 text-center">
                            <p class="text-sm text-gray-500">No submissions yet.</p>
                            <a href="{{ route('register.show') }}" target="_blank" rel="noopener noreferrer"
                               class="mt-2 inline-block text-sm font-medium text-indigo-600 hover:underline">
                                Open the public form ↗
                            </a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($submissions->hasPages())
        <div class="mt-4">
            {{ $submissions->links() }}
        </div>
    @endif
</x-layouts.admin>
