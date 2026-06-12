<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\FormField;
use App\Models\FormSubmission;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $events = Event::query()
            ->with(['booths' => fn ($q) => $q->orderBy('code')])
            ->withCount('booths')
            ->latest()
            ->get();

        $stats = [
            'events' => Event::query()->count(),
            'booths' => $events->sum(fn (Event $e) => $e->booths->count()),
            'fields' => FormField::query()->count(),
            'active_fields' => FormField::query()->where('is_active', true)->count(),
            'submissions' => FormSubmission::query()->count(),
        ];

        return view('home', compact('events', 'stats'));
    }
}
