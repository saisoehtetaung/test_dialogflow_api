<?php

namespace App\Http\Controllers;

use App\Enums\Occupation;
use App\Models\Event;
use App\Models\EventRegistration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EventRegistrationController extends Controller
{
    public function create(Event $event): View
    {
        $occupations = Occupation::values();

        return view('registrations.create', compact('event', 'occupations'));
    }

    public function store(Request $request, Event $event): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'occupation' => ['required', 'string', Rule::in(Occupation::values())],
        ]);

        $registration = EventRegistration::query()->updateOrCreate(
            [
                'event_id' => $event->id,
                'email' => $validated['email'],
            ],
            [
                'name' => $validated['name'],
                'occupation' => $validated['occupation'],
                'session_token' => Str::random(40),
                'registered_at' => now(),
            ],
        );

        session(['registration.'.$event->id => $registration->id]);

        return redirect()
            ->route('events.qa.show', $event)
            ->with('success', 'Registered successfully. You can now ask questions about this event.');
    }
}
