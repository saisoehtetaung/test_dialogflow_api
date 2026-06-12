<x-layouts.app>
    <x-partials.public-nav />

    <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_24rem]">
        {{-- LEFT: Submission summary + interview intro --}}
        <section class="bg-white dark:bg-gray-950 lg:border-r lg:border-gray-200 dark:lg:border-gray-800">
            <div class="border-b border-gray-200 px-6 py-7 dark:border-gray-800">
                <div class="mx-auto w-full max-w-3xl">
                    <p class="text-xs font-semibold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">Step 2 of 2</p>
                    <h1 class="mt-1 text-2xl font-semibold tracking-tight">Thanks — let's chat for a moment</h1>
                    <p class="mt-1 max-w-2xl text-sm text-gray-600 dark:text-gray-400">
                        Your registration is complete. To help us improve future events, our AI assistant
                        will ask a few quick questions about your experience. It usually takes under 2 minutes.
                    </p>
                </div>
            </div>

            <div class="mx-auto w-full max-w-3xl px-6 py-8">
                <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Your registration</h2>
                    <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">Submission #</dt>
                            <dd class="mt-0.5 font-mono text-gray-900 dark:text-gray-100">#{{ $submission->id }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">Submitted</dt>
                            <dd class="mt-0.5 text-gray-900 dark:text-gray-100">{{ $submission->created_at->format('M j, Y · H:i') }}</dd>
                        </div>
                        @foreach (collect($submission->data ?? []) as $key => $value)
                            @continue(in_array($key, ['password'], true))
                            <div class="sm:col-span-1">
                                <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ \Illuminate\Support\Str::headline($key) }}</dt>
                                <dd class="mt-0.5 text-gray-900 dark:text-gray-100">
                                    @if (is_array($value))
                                        {{ implode(', ', array_map(fn ($v) => is_scalar($v) ? (string) $v : json_encode($v), $value)) }}
                                    @else
                                        {{ is_bool($value) ? ($value ? 'Yes' : 'No') : $value }}
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </div>

                <div class="mt-6 flex flex-col-reverse items-stretch gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <a href="{{ route('register.show') }}"
                       class="inline-flex items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">
                        Register another person
                    </a>
                    <button type="button" data-start-interview
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-950">
                        Start the interview
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4">
                            <path d="M5 12h14M13 5l7 7-7 7"/>
                        </svg>
                    </button>
                </div>
            </div>
        </section>

        {{-- RIGHT: Interview chat --}}
        <div id="chat" class="contents">
            <x-partials.chat-panel
                mode="interview"
                :submissionId="$submission->id"
                header-title="Post-event interview"
                header-subtitle="Powered by Dialogflow CX"
                greeting="Hi! Thanks again for joining us. Could you start by telling me a bit about your role and why you attended?"
            />
        </div>
    </div>

    @push('scripts')
        <script type="module" src="{{ Vite::asset('resources/js/chat.js') }}"></script>
        <script>
            // Focus the chat input (and scroll to it on mobile) when "Start the interview" is clicked.
            document.addEventListener('DOMContentLoaded', function () {
                const startBtn = document.querySelector('[data-start-interview]');
                const chatPanel = document.querySelector('[data-chat-panel]');
                if (!startBtn || !chatPanel) return;
                const input = chatPanel.querySelector('[data-chat-input]');

                startBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    // On mobile the chat sits below the form — scroll to it first.
                    if (window.matchMedia('(max-width: 1023px)').matches) {
                        chatPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                    // Focus the textarea after the scroll animation starts.
                    setTimeout(function () { if (input) input.focus(); }, 50);
                });
            });
        </script>
    @endpush
</x-layouts.app>
