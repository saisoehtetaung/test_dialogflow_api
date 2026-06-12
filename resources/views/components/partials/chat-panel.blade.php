@props([
    'mode' => 'registration',        // 'registration' | 'interview'
    'sessionId' => null,             // optional pre-seeded session id (defaults to localStorage)
    'submissionId' => null,          // only for interview mode
    'endpoint' => null,              // override endpoint; defaults to api.chat.send / api.chat.interview
    'sticky' => true,                // sticky on lg+ viewports
    'headerTitle' => 'AI Assistant',
    'headerSubtitle' => 'Powered by Dialogflow CX',
    'greeting' => 'Hi! I can answer questions about the event and help you fill in the form. What would you like to know?',
])

@php
    $endpoint ??= $mode === 'interview' ? route('api.chat.interview') : route('api.chat.send');
    $stickyClasses = $sticky
        ? 'lg:sticky lg:top-[57px] lg:h-[calc(100vh-57px)]'
        : '';
@endphp

<aside
    data-chat-panel
    data-mode="{{ $mode }}"
    data-endpoint="{{ $endpoint }}"
    @if ($sessionId) data-session-id="{{ $sessionId }}" @endif
    @if ($submissionId) data-submission-id="{{ $submissionId }}" @endif
    class="bg-gray-50 dark:bg-gray-900/50 {{ $stickyClasses }} lg:border-l lg:border-gray-200 dark:lg:border-gray-800"
>
    <div class="flex h-full max-h-[calc(100vh-57px)] flex-col">
        <header class="flex items-center justify-between border-b border-gray-200 bg-white px-5 py-3.5 dark:border-gray-800 dark:bg-gray-950">
            <div class="flex items-center gap-2.5">
                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-br from-indigo-500 to-indigo-600 text-xs font-bold text-white shadow-sm">
                    {{ $mode === 'interview' ? 'Q' : 'AI' }}
                </div>
                <div>
                    <h2 class="text-sm font-semibold tracking-tight">{{ $headerTitle }}</h2>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400">{{ $headerSubtitle }}</p>
                </div>
            </div>
            <button type="button" data-chat-clear
                    class="rounded-md px-2 py-1 text-xs font-medium text-gray-500 transition hover:bg-gray-100 hover:text-gray-900 dark:hover:bg-gray-800 dark:hover:text-white">
                Clear
            </button>
        </header>

        <div data-chat-messages class="min-h-0 flex-1 space-y-4 overflow-y-auto px-5 py-5">
            <div class="flex gap-3">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-indigo-500 to-indigo-600 text-xs font-bold text-white shadow-sm">
                    {{ $mode === 'interview' ? 'Q' : 'AI' }}
                </div>
                <div class="rounded-2xl rounded-tl-md bg-white px-4 py-3 text-sm text-gray-800 shadow-sm ring-1 ring-gray-200 dark:bg-gray-950 dark:text-gray-100 dark:ring-gray-800">
                    {{ $greeting }}
                </div>
            </div>
        </div>

        <form data-chat-form class="border-t border-gray-200 bg-white p-3 dark:border-gray-800 dark:bg-gray-950">
            <div class="flex items-end gap-2 rounded-xl border border-gray-300 bg-white p-1.5 transition focus-within:border-indigo-500 focus-within:ring-2 focus-within:ring-indigo-500/20 dark:border-gray-700 dark:bg-gray-900/60">
                <textarea data-chat-input rows="1" required maxlength="4000"
                          placeholder="{{ $mode === 'interview' ? 'Share your thoughts…' : 'Ask me anything…' }}"
                          class="block w-full resize-none border-0 bg-transparent px-2 py-1.5 text-sm text-gray-900 focus:outline-none focus:ring-0 dark:text-gray-100"></textarea>
                <button type="submit" data-chat-send
                        class="inline-flex shrink-0 items-center justify-center rounded-lg bg-indigo-600 p-2 text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 disabled:opacity-50">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4">
                        <path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/>
                    </svg>
                    <span class="sr-only">Send message</span>
                </button>
            </div>
            <p data-chat-status class="mt-1.5 hidden text-xs text-gray-500">Thinking…</p>
        </form>
    </div>
</aside>
