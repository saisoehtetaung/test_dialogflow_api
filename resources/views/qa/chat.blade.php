@extends('layouts.app')

@section('title', 'Q&A — '.$event->name)

@section('content')
    <a href="{{ route('events.show', $event) }}" class="text-sm text-indigo-600 hover:underline">&larr; {{ $event->name }}</a>
    <h1 class="mt-2 text-2xl font-bold">Event Q&A</h1>
    <p class="text-sm text-slate-600">Registered as {{ $registration->name }} ({{ $registration->email }})</p>

    <div id="qa-chat"
         class="mt-6 flex flex-col rounded-xl border border-slate-200 bg-white shadow-sm"
         data-ask-url="{{ route('events.qa.ask', $event) }}"
         data-start-url="{{ route('events.qa.start', $event) }}"
         data-analyze-url="{{ url('/api/analyze-intent') }}"
         data-session-id="{{ $sessionId }}">
        <div id="qa-messages" class="flex max-h-[28rem] min-h-[16rem] flex-col gap-3 overflow-y-auto p-4">
            @forelse ($messages as $message)
                <div class="{{ $message->role === 'user' ? 'ml-auto max-w-[85%] rounded-lg bg-indigo-600 px-3 py-2 text-sm text-white' : 'mr-auto max-w-[85%] rounded-lg bg-slate-100 px-3 py-2 text-sm text-slate-800' }}">
                    {{ $message->display_content }}
                </div>
            @empty
                <p id="qa-empty" class="text-center text-sm text-slate-500">Starting conversation...</p>
            @endforelse
        </div>

        <div id="qa-error" class="hidden border-t border-red-200 bg-red-50 px-4 py-2 text-sm text-red-700"></div>

        <div class="flex items-center justify-between gap-2 border-t border-slate-200 px-4 py-2">
            <button type="button" id="qa-analyze-intent"
                    class="rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-medium text-indigo-700 hover:bg-indigo-100 disabled:opacity-50">
                Analyze Intent (Gemini)
            </button>
            <p id="qa-intent-result" class="hidden flex-1 truncate text-xs text-slate-600"></p>
        </div>

        <form id="qa-form" class="flex gap-2 border-t border-slate-200 p-4">
            <input type="text" id="qa-input" name="question" placeholder="Type your question or reply…" required
                   class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                   autocomplete="off">
            <button type="submit" id="qa-submit"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50">
                Send
            </button>
        </form>
    </div>
@endsection

@push('scripts')
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/js/qa-chat.js'])
    @else
        <script src="{{ asset('js/qa-chat.js') }}" defer></script>
    @endif
@endpush
