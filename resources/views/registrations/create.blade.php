@extends('layouts.app')

@section('title', 'Register')

@section('content')
    <a href="{{ route('events.show', $event) }}" class="text-sm text-indigo-600 hover:underline">&larr; {{ $event->name }}</a>
    <h1 class="mb-2 mt-2 text-2xl font-bold">Register for Event</h1>
    <p class="mb-6 text-slate-600">Register to access the Q&A assistant for this event.</p>

    <form method="POST" action="{{ route('events.register.store', $event) }}" class="max-w-md space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf

        <div>
            <label for="name" class="block text-sm font-medium text-slate-700">Your name</label>
            <input type="text" name="name" id="name" value="{{ old('name') }}" required
                   class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
            @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
            <input type="email" name="email" id="email" value="{{ old('email') }}" required
                   class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
            @error('email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="occupation" class="block text-sm font-medium text-slate-700">What is your occupation?</label>
            <select name="occupation" id="occupation" required
                    class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                <option value="" disabled {{ old('occupation') ? '' : 'selected' }}>---</option>
                @foreach ($occupations as $occupation)
                    <option value="{{ $occupation }}" @selected(old('occupation') === $occupation)>{{ $occupation }}</option>
                @endforeach
            </select>
            @error('occupation')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>

        <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
            Register &amp; Open Q&A
        </button>
    </form>
@endsection
