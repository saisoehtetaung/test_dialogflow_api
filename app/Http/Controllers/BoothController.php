<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BoothController extends Controller
{
    public function create(Event $event): View
    {
        return view('booths.create', compact('event'));
    }

    public function store(Request $request, Event $event): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:64',
            'description' => 'nullable|string',
            'featured_products' => 'nullable|string',
            'floor_zone' => 'nullable|string|max:128',
        ]);

        $event->booths()->create($validated);

        return redirect()
            ->route('events.show', $event)
            ->with('success', 'Booth added successfully.');
    }
}
