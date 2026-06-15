@php
    use Illuminate\Support\Str;

    /** @var \App\Models\FormSubmission $submission */
    /** @var \Illuminate\Support\Collection<int, \App\Models\ChatMessage> $messages */
    /** @var \Illuminate\Support\Collection<int, \App\Models\ChatMessage> $registrationChat */
    /** @var array<string, mixed> $stats */

    $data = collect($submission->data ?? []);
    $fullName = $data->get('full_name') ?: '—';
    $email = $data->get('email');
    $phone = $data->get('phone_number');
    $company = $data->get('company');
    $industry = $data->get('industry');
    $department = $data->get('department');
    $post = $data->get('post');
    $postCode = $data->get('post_code');
    $address = $data->get('address');
    $category = $data->get('category');
    $organization = $data->get('organization');
    $optOut = $data->get('opt_out');

    $hasInterview = $messages->isNotEmpty();
    $avgConfidence = $stats['avg_confidence'] ?? null;
    $confidencePct = $avgConfidence !== null ? (int) round($avgConfidence * 100) : null;
    $confidenceLabel = match (true) {
        $avgConfidence === null => null,
        $avgConfidence >= 0.9 => 'high',
        $avgConfidence >= 0.7 => 'medium',
        default => 'low',
    };
    $confidenceBarColor = match ($confidenceLabel) {
        'high' => 'bg-emerald-500',
        'medium' => 'bg-amber-500',
        'low' => 'bg-rose-500',
        default => 'bg-gray-300 dark:bg-gray-700',
    };

    $durationMinutes = ($stats['started_at'] && $stats['ended_at'])
        ? max(0, (int) round($stats['started_at']->diffInMinutes($stats['ended_at'])))
        : null;

    $initials = collect(explode(' ', (string) $fullName))
        ->filter()
        ->take(2)
        ->map(fn ($part) => Str::upper(Str::substr($part, 0, 1)))
        ->implode('') ?: '?';
@endphp

<x-layouts.admin title="{{ $fullName }}">
    {{-- Status pill + action --}}
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        @if ($hasInterview)
            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-400/30">
                <span class="relative flex h-1.5 w-1.5">
                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                </span>
                Interview complete
            </span>
        @else
            <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600 ring-1 ring-inset ring-gray-300 dark:bg-gray-800 dark:text-gray-300 dark:ring-gray-700">
                <span class="h-1.5 w-1.5 rounded-full bg-gray-400 dark:bg-gray-500"></span>
                Interview not started
            </span>
        @endif
        <div class="flex flex-wrap items-center gap-2 sm:flex-nowrap print:hidden">
            <a href="{{ route('register.interview', $submission) }}" target="_blank" rel="noopener noreferrer"
               class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">
                Open public interview page
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5">
                    <path d="M7 17L17 7M17 7H7M17 7v10"/>
                </svg>
            </a>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-[18rem_minmax(0,1fr)]">
        {{-- ============================================================
             LEFT: Registrant profile
             ============================================================ --}}
        <aside class="space-y-5">
            {{-- Profile card --}}
            <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <div class="px-5 py-4">
                    <div class="flex items-center gap-3">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-sm font-bold text-white shadow-sm">
                            {{ $initials }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <h3 class="truncate text-lg font-semibold tracking-tight text-gray-900 dark:text-white">{{ $fullName }}</h3>
                            @if ($post || $company)
                                <p class="mt-0.5 truncate text-sm text-gray-500 dark:text-gray-400">
                                    @if ($post)<span>{{ $post }}</span>@endif
                                    @if ($post && $company)<span class="mx-1 text-gray-300 dark:text-gray-600">·</span>@endif
                                    @if ($company)<span>{{ $company }}</span>@endif
                                </p>
                            @endif
                        </div>
                    </div>

                    <div class="mt-3 space-y-1.5 text-sm">
                        @if ($email)
                            <a href="mailto:{{ $email }}"
                               class="flex items-center gap-2.5 rounded-lg px-2 py-1.5 -mx-2 text-gray-700 transition hover:bg-gray-50 hover:text-indigo-600 dark:text-gray-200 dark:hover:bg-gray-800 dark:hover:text-indigo-400">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 shrink-0 text-gray-400 dark:text-gray-500">
                                    <rect x="2" y="4" width="20" height="16" rx="2"/>
                                    <path d="m22 7-10 5L2 7"/>
                                </svg>
                                <span class="truncate">{{ $email }}</span>
                            </a>
                        @endif
                        @if ($phone)
                            <a href="tel:{{ $phone }}"
                               class="flex items-center gap-2.5 rounded-lg px-2 py-1.5 -mx-2 text-gray-700 transition hover:bg-gray-50 hover:text-indigo-600 dark:text-gray-200 dark:hover:bg-gray-800 dark:hover:text-indigo-400">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 shrink-0 text-gray-400 dark:text-gray-500">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/>
                                </svg>
                                <span class="truncate">{{ $phone }}</span>
                            </a>
                        @endif
                    </div>
                </div>
            </section>

            {{-- Work card --}}
            @if ($company || $industry || $department || $post)
                <x-admin.card title="Professional">
                    <dl class="divide-y divide-gray-100 dark:divide-gray-800">
                        @if ($company)
                            <x-admin.dl-row label="Company" :value="$company" />
                        @endif
                        @if ($industry)
                            <x-admin.dl-row label="Industry">
                                <x-admin.chip>{{ $industry }}</x-admin.chip>
                            </x-admin.dl-row>
                        @endif
                        @if ($department)
                            <x-admin.dl-row label="Department" :value="$department" />
                        @endif
                        @if ($post)
                            <x-admin.dl-row label="Post" :value="$post" />
                        @endif
                    </dl>
                </x-admin.card>
            @endif

            {{-- Location card --}}
            @if ($address || $postCode)
                <x-admin.card title="Location">
                    <dl class="divide-y divide-gray-100 dark:divide-gray-800">
                        @if ($postCode)
                            <x-admin.dl-row label="Post code" :value="$postCode" />
                        @endif
                        @if ($address)
                            <x-admin.dl-row label="Address" :value="$address" />
                        @endif
                    </dl>
                </x-admin.card>
            @endif

            {{-- Preferences card --}}
            <x-admin.card title="Preferences">
                <dl class="divide-y divide-gray-100 dark:divide-gray-800">
                    <x-admin.dl-row label="Opt-out">
                        @if ($optOut)
                            <x-admin.chip tone="rose">Opted out</x-admin.chip>
                        @else
                            <x-admin.chip tone="emerald">Subscribed</x-admin.chip>
                        @endif
                    </x-admin.dl-row>
                    @if ($category)
                        <x-admin.dl-row label="Category" :value="$category" />
                    @endif
                    @if ($organization)
                        <x-admin.dl-row label="Organization" :value="$organization" />
                    @endif
                </dl>
            </x-admin.card>

            {{-- Registration chat (compact) --}}
            @if ($registrationChat->isNotEmpty())
                <x-admin.card title="Pre-submit chat" :badge="$registrationChat->count().' '.Str::plural('message', $registrationChat->count())">
                    <ul class="space-y-2.5">
                        @foreach ($registrationChat as $m)
                            @php $isUser = $m->role->value === 'user'; @endphp
                            <li class="rounded-lg border border-gray-100 p-2.5 dark:border-gray-800">
                                <div class="flex items-center justify-between text-[10px] font-semibold uppercase tracking-wider {{ $isUser ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-500 dark:text-gray-400' }}">
                                    <span>{{ $isUser ? 'User' : 'Assistant' }}</span>
                                    <span class="font-mono text-gray-400 dark:text-gray-500">{{ $m->created_at->format('g:i A') }}</span>
                                </div>
                                <p class="mt-1 text-xs leading-relaxed text-gray-700 dark:text-gray-300">{{ Str::limit($m->content, 160) }}</p>
                            </li>
                        @endforeach
                    </ul>
                </x-admin.card>
            @endif
        </aside>

        {{-- ============================================================
             RIGHT: Interview transcript
             ============================================================ --}}
        <section class="min-w-0">
            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
                {{-- Summary bar (renders in flow, not sticky) --}}
                <div class="border-b border-gray-200 bg-white px-5 py-3 dark:border-gray-800 dark:bg-gray-900">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-indigo-500 to-indigo-600 text-white shadow-sm">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4">
                                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                                </svg>
                            </div>
                            <h3 class="text-sm font-semibold tracking-tight text-gray-900 dark:text-white">Interview transcript</h3>
                        </div>
                    </div>
                </div>

                {{-- Body: empty state OR timeline --}}
                @if (! $hasInterview)
                    <div class="px-5 py-16 text-center">
                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                            </svg>
                        </div>
                        <h4 class="mt-4 text-sm font-semibold text-gray-900 dark:text-white">No interview yet</h4>
                        <p class="mx-auto mt-1.5 max-w-xs text-sm text-gray-500 dark:text-gray-400">
                            The interviewee hasn't opened the interview page yet, or the AI assistant isn't configured.
                        </p>
                        <a href="{{ route('register.interview', $submission) }}" target="_blank" rel="noopener noreferrer"
                           class="mt-5 inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-900">
                            Open interview page
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5">
                                <path d="M7 17L17 7M17 7H7M17 7v10"/>
                            </svg>
                        </a>
                    </div>
                @else
                    <ol class="relative divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach ($messages as $idx => $m)
                            @php
                                $isUser = $m->role->value === 'user';
                                $meta = $m->metadata ?? [];
                                $intent = $meta['intent'] ?? null;
                                $confidence = $meta['match_confidence'] ?? null;
                                $turnConfidenceLabel = match (true) {
                                    $confidence === null => null,
                                    $confidence >= 0.9 => 'high',
                                    $confidence >= 0.7 => 'medium',
                                    default => 'low',
                                };
                                $turnBarColor = match ($turnConfidenceLabel) {
                                    'high' => 'bg-emerald-500',
                                    'medium' => 'bg-amber-500',
                                    'low' => 'bg-rose-500',
                                    default => 'bg-gray-300 dark:bg-gray-700',
                                };
                                $turnPct = $confidence !== null ? (int) round($confidence * 100) : null;
                            @endphp

                            <li class="flex gap-2 px-4 {{ $loop->first ? 'pt-3' : 'py-2.5' }} {{ $loop->last ? 'pb-4' : '' }} {{ $isUser ? 'flex-row-reverse' : '' }}">
                                {{-- Avatar --}}
                                <div @class([
                                    'flex h-6 w-6 shrink-0 items-center justify-center rounded-lg text-[10px] font-bold text-white shadow-sm ring-1 ring-white dark:ring-gray-900',
                                    'bg-gradient-to-br from-indigo-500 to-violet-600' => ! $isUser,
                                    'bg-gray-700' => $isUser,
                                ])>
                                    {{ $isUser ? 'U' : 'AI' }}
                                </div>

                                {{-- Turn body --}}
                                <div class="min-w-0 flex-1 {{ $isUser ? 'flex flex-col items-end' : '' }}">
                                    {{-- Meta line --}}
                                    <div @class([
                                        'mb-0.5 text-[10px] font-semibold uppercase tracking-wider',
                                        'text-right text-gray-700 dark:text-gray-200' => $isUser,
                                        'text-indigo-600 dark:text-indigo-400' => ! $isUser,
                                    ])>{{ $isUser ? 'User' : 'Assistant' }}</div>

                                    {{-- Bubble --}}
                                    <div @class([
                                        'w-fit max-w-lg whitespace-pre-line break-words text-sm leading-relaxed shadow-sm ring-1',
                                        'rounded-xl rounded-tl-sm bg-white px-3 py-2 text-gray-800 ring-gray-200 dark:bg-gray-950 dark:text-gray-100 dark:ring-gray-800' => ! $isUser,
                                        'rounded-xl rounded-tr-sm bg-indigo-600 px-3 py-2 text-white ring-indigo-700/20' => $isUser,
                                    ])>{{ $m->content }}</div>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>
        </section>
    </div>
</x-layouts.admin>
