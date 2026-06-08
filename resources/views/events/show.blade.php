@extends('layouts.app')

@section('title', $event->name)

@section('content')
    <div class="mb-6">
        <a href="{{ route('events.index') }}" class="text-sm text-indigo-600 hover:underline">&larr; All events</a>
        <h1 class="mt-2 text-2xl font-bold">{{ $event->name }}</h1>
        @if ($event->venue)
            <p class="text-slate-600">{{ $event->venue }}</p>
        @endif
        @if ($event->description)
            <p class="mt-2 text-slate-700">{{ $event->description }}</p>
        @endif
    </div>

    <div class="mb-8 flex flex-wrap gap-3">
        <a href="{{ route('events.booths.create', $event) }}"
           class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-50">
            Add Booth
        </a>
        <a href="{{ route('events.register.create', $event) }}"
           class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-50">
            Register for Event
        </a>
        <a href="{{ route('events.qa.show', $event) }}"
           class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
            Q&A Chat
        </a>
    </div>

    <h2 class="mb-3 text-lg font-semibold">Booths</h2>
    @if ($event->booths->isEmpty())
        <p class="text-slate-600">No booths yet.</p>
    @else
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-medium text-slate-600">Name</th>
                        <th class="px-4 py-3 text-left font-medium text-slate-600">Code</th>
                        <th class="px-4 py-3 text-left font-medium text-slate-600">Zone</th>
                        <th class="px-4 py-3 text-left font-medium text-slate-600">Description</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($event->booths as $booth)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $booth->name }}</td>
                            <td class="px-4 py-3">{{ $booth->code ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $booth->floor_zone ?? '—' }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $booth->description ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
