@extends('layouts.app')

@section('title', 'Events')

@section('content')
    <div class="mb-6 flex items-center justify-between">
        <h1 class="text-2xl font-bold">Events</h1>
        <a href="{{ route('events.create') }}"
           class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
            Create Event
        </a>
    </div>

    @if ($events->isEmpty())
        <p class="text-slate-600">No events yet. <a href="{{ route('events.create') }}" class="text-indigo-600 underline">Create one</a>.</p>
    @else
        <div class="grid gap-4 sm:grid-cols-2">
            @foreach ($events as $event)
                <a href="{{ route('events.show', $event) }}"
                   class="block rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-indigo-300">
                    <h2 class="font-semibold text-slate-900">{{ $event->name }}</h2>
                    @if ($event->venue)
                        <p class="mt-1 text-sm text-slate-500">{{ $event->venue }}</p>
                    @endif
                    @if ($event->starts_at)
                        <p class="mt-2 text-xs text-slate-400">{{ $event->starts_at->format('M j, Y g:i A') }}</p>
                    @endif
                </a>
            @endforeach
        </div>
    @endif
@endsection
