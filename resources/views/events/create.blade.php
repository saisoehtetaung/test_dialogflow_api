@extends('layouts.app')

@section('title', 'Create Event')

@section('content')
    <h1 class="mb-6 text-2xl font-bold">Create Event</h1>

    <form method="POST" action="{{ route('events.store') }}" class="max-w-2xl space-y-6 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf

        <fieldset class="space-y-4">
            <legend class="text-sm font-semibold text-slate-800">Basic information</legend>

            <div>
                <label for="name" class="block text-sm font-medium text-slate-700">Name</label>
                <input type="text" name="name" id="name" value="{{ old('name') }}" required
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="short_name" class="block text-sm font-medium text-slate-700">Short name</label>
                    <input type="text" name="short_name" id="short_name" value="{{ old('short_name') }}"
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label for="edition" class="block text-sm font-medium text-slate-700">Edition</label>
                    <input type="text" name="edition" id="edition" value="{{ old('edition') }}"
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>

            <div>
                <label for="organizer" class="block text-sm font-medium text-slate-700">Organizer</label>
                <input type="text" name="organizer" id="organizer" value="{{ old('organizer') }}"
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>

            <div>
                <label for="description" class="block text-sm font-medium text-slate-700">Description</label>
                <textarea name="description" id="description" rows="4"
                          class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">{{ old('description') }}</textarea>
            </div>
        </fieldset>

        <fieldset class="space-y-4">
            <legend class="text-sm font-semibold text-slate-800">Venue &amp; schedule</legend>

            <div>
                <label for="venue" class="block text-sm font-medium text-slate-700">Venue</label>
                <input type="text" name="venue" id="venue" value="{{ old('venue') }}"
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>

            <div>
                <label for="venue_address" class="block text-sm font-medium text-slate-700">Venue address</label>
                <textarea name="venue_address" id="venue_address" rows="2"
                          class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('venue_address') }}</textarea>
            </div>

            <div>
                <label for="opening_hours" class="block text-sm font-medium text-slate-700">Opening hours</label>
                <input type="text" name="opening_hours" id="opening_hours" value="{{ old('opening_hours') }}"
                       placeholder="e.g. 10:00–17:00 daily"
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="starts_at" class="block text-sm font-medium text-slate-700">Starts at</label>
                    <input type="datetime-local" name="starts_at" id="starts_at" value="{{ old('starts_at') }}"
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label for="ends_at" class="block text-sm font-medium text-slate-700">Ends at</label>
                    <input type="datetime-local" name="ends_at" id="ends_at" value="{{ old('ends_at') }}"
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                    @error('ends_at')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>
        </fieldset>

        <fieldset class="space-y-4">
            <legend class="text-sm font-semibold text-slate-800">Contact &amp; registration</legend>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="contact_phone" class="block text-sm font-medium text-slate-700">Contact phone</label>
                    <input type="text" name="contact_phone" id="contact_phone" value="{{ old('contact_phone') }}"
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label for="contact_email" class="block text-sm font-medium text-slate-700">Contact email</label>
                    <input type="email" name="contact_email" id="contact_email" value="{{ old('contact_email') }}"
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                    @error('contact_email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label for="registration_url" class="block text-sm font-medium text-slate-700">Visitor registration URL</label>
                <input type="url" name="registration_url" id="registration_url" value="{{ old('registration_url') }}"
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                @error('registration_url')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="vip_registration_url" class="block text-sm font-medium text-slate-700">VIP registration URL</label>
                <input type="url" name="vip_registration_url" id="vip_registration_url" value="{{ old('vip_registration_url') }}"
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                @error('vip_registration_url')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="seminar_url" class="block text-sm font-medium text-slate-700">Seminar registration URL</label>
                <input type="url" name="seminar_url" id="seminar_url" value="{{ old('seminar_url') }}"
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                @error('seminar_url')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
        </fieldset>

        <fieldset class="space-y-4">
            <legend class="text-sm font-semibold text-slate-800">Event statistics</legend>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="expected_exhibitors" class="block text-sm font-medium text-slate-700">Expected exhibitors</label>
                    <input type="number" name="expected_exhibitors" id="expected_exhibitors" value="{{ old('expected_exhibitors') }}" min="0"
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label for="expected_products" class="block text-sm font-medium text-slate-700">Expected products</label>
                    <input type="text" name="expected_products" id="expected_products" value="{{ old('expected_products') }}"
                           placeholder="e.g. 6,500+"
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label for="participating_regions" class="block text-sm font-medium text-slate-700">Participating regions</label>
                    <input type="text" name="participating_regions" id="participating_regions" value="{{ old('participating_regions') }}"
                           placeholder="e.g. 20+ countries"
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>
        </fieldset>

        <button type="submit"
                class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
            Save Event
        </button>
    </form>
@endsection
