@extends('layouts.app')

@section('title', 'Add Booth')

@section('content')
    <a href="{{ route('events.show', $event) }}" class="text-sm text-indigo-600 hover:underline">&larr; {{ $event->name }}</a>
    <h1 class="mb-6 mt-2 text-2xl font-bold">Add Booth</h1>

    <form method="POST" action="{{ route('events.booths.store', $event) }}" class="max-w-xl space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf

        <div>
            <label for="name" class="block text-sm font-medium text-slate-700">Booth name</label>
            <input type="text" name="name" id="name" value="{{ old('name') }}" required
                   class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
            @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="code" class="block text-sm font-medium text-slate-700">Code</label>
            <input type="text" name="code" id="code" value="{{ old('code') }}"
                   class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
        </div>

        <div>
            <label for="floor_zone" class="block text-sm font-medium text-slate-700">Floor / zone</label>
            <input type="text" name="floor_zone" id="floor_zone" value="{{ old('floor_zone') }}"
                   class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
        </div>

        <div>
            <label for="description" class="block text-sm font-medium text-slate-700">Description</label>
            <textarea name="description" id="description" rows="3"
                      class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('description') }}</textarea>
        </div>

        <div>
            <label for="featured_products" class="block text-sm font-medium text-slate-700">Featured products</label>
            <textarea name="featured_products" id="featured_products" rows="3"
                      placeholder="Products showcased at this booth"
                      class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('featured_products') }}</textarea>
        </div>

        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
            Save Booth
        </button>
    </form>
@endsection
