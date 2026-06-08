@extends('layouts.app')

@section('title', 'Home')

@section('content')
    <div class="rounded-xl border border-slate-200 bg-white p-8 shadow-sm">
        <h1 class="text-2xl font-bold text-slate-900">Event Q&A Assistant</h1>
        <p class="mt-2 text-slate-600">
            Create events and booths, register attendees, then ask questions grounded in your event database.
        </p>
        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('events.index') }}"
               class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                Browse Events
            </a>
            <a href="{{ route('events.create') }}"
               class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Create Event
            </a>
        </div>
    </div>
@endsection
