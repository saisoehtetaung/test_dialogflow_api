<x-layouts.admin title="Submission #{{ $submission->id }}">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('admin.submissions.index') }}"
               class="inline-flex items-center gap-1 text-sm font-medium text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
                All submissions
            </a>
            <h2 class="mt-1 text-xl font-semibold tracking-tight">Submission #{{ $submission->id }}</h2>
            <p class="text-xs text-gray-500">
                Submitted {{ $submission->created_at->format('M j, Y · H:i') }}
                @if ($submission->ip_address) · IP {{ preg_replace('/\.\d+$/', '.***', $submission->ip_address) }} @endif
            </p>
        </div>
        <a href="{{ route('register.interview', $submission) }}" target="_blank" rel="noopener noreferrer"
           class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">
            Open public interview page ↗
        </a>
    </div>

    <div class="grid gap-6 lg:grid-cols-[20rem_minmax(0,1fr)]">
        {{-- LEFT: registration data --}}
        <aside class="space-y-6">
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Registrant data</h3>
                <dl class="mt-3 space-y-3 text-sm">
                    @forelse (collect($submission->data ?? []) as $key => $value)
                        @continue(in_array($key, ['password'], true))
                        <div>
                            <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ \Illuminate\Support\Str::headline($key) }}</dt>
                            <dd class="mt-0.5 break-words text-gray-900 dark:text-gray-100">
                                @if (is_array($value))
                                    {{ implode(', ', array_map(fn ($v) => is_scalar($v) ? (string) $v : json_encode($v), $value)) }}
                                @else
                                    {{ is_bool($value) ? ($value ? 'Yes' : 'No') : $value }}
                                @endif
                            </dd>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">No data recorded.</p>
                    @endforelse
                </dl>
            </section>

            @if ($registrationChat->isNotEmpty())
                <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Registration chat</h3>
                    <p class="mt-1 text-xs text-gray-500">{{ $registrationChat->count() }} {{ Str::plural('message', $registrationChat->count()) }}</p>
                    <ul class="mt-3 space-y-2 text-xs">
                        @foreach ($registrationChat as $m)
                            <li class="rounded-md border border-gray-100 p-2 dark:border-gray-800">
                                <div class="flex items-center justify-between text-[10px] uppercase tracking-wider text-gray-400">
                                    <span>{{ $m->role->value }}</span>
                                    <span>{{ $m->created_at->format('H:i:s') }}</span>
                                </div>
                                <p class="mt-1 text-gray-800 dark:text-gray-200">{{ \Illuminate\Support\Str::limit($m->content, 140) }}</p>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </aside>

        {{-- RIGHT: interview transcript --}}
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Interview transcript</h3>
                @if ($messages->isNotEmpty())
                    <span class="inline-flex items-center gap-1 rounded-full bg-indigo-100 px-2 py-0.5 text-xs font-medium text-indigo-700 dark:bg-indigo-900/60 dark:text-indigo-200">
                        {{ $messages->count() }} {{ Str::plural('turn', $messages->count()) }}
                    </span>
                @endif
            </div>

            @if ($messages->isEmpty())
                <div class="rounded-lg border border-dashed border-gray-300 px-4 py-12 text-center dark:border-gray-700">
                    <p class="text-sm font-medium text-gray-700 dark:text-gray-200">No interview yet</p>
                    <p class="mt-1 text-xs text-gray-500">The interviewee hasn't opened the interview page yet, or the AI assistant isn't configured.</p>
                </div>
            @else
                <ol class="space-y-4">
                    @foreach ($messages as $m)
                        @php
                            $isUser = $m->role->value === 'user';
                            $meta = $m->metadata ?? [];
                            $intent = $meta['intent'] ?? null;
                            $confidence = $meta['match_confidence'] ?? null;
                        @endphp
                        <li class="flex gap-3">
                            <div @class([
                                'flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-bold text-white shadow-sm',
                                'bg-gradient-to-br from-indigo-500 to-indigo-600' => ! $isUser,
                                'bg-gray-700' => $isUser,
                            ])>
                                {{ $isUser ? 'U' : 'AI' }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2 text-[11px] uppercase tracking-wider text-gray-400">
                                    <span>{{ $m->role->value }}</span>
                                    <span>·</span>
                                    <span>{{ $m->created_at->format('M j, H:i:s') }}</span>
                                    @if ($intent)
                                        <span>·</span>
                                        <span class="rounded bg-indigo-50 px-1.5 py-0.5 font-mono normal-case text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-200">
                                            {{ $intent }}
                                        </span>
                                    @endif
                                    @if ($confidence !== null)
                                        <span>·</span>
                                        <span>{{ number_format((float) $confidence * 100, 0) }}%</span>
                                    @endif
                                </div>
                                <div @class([
                                    'mt-1 rounded-2xl px-4 py-3 text-sm shadow-sm ring-1 whitespace-pre-wrap',
                                    'rounded-tl-md bg-white text-gray-800 ring-gray-200 dark:bg-gray-950 dark:text-gray-100 dark:ring-gray-800' => ! $isUser,
                                    'rounded-tl-md bg-gray-50 text-gray-900 ring-gray-200 dark:bg-gray-800/40 dark:text-gray-100 dark:ring-gray-700' => $isUser,
                                ])>
                                    {{ $m->content }}
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    </div>
</x-layouts.admin>
