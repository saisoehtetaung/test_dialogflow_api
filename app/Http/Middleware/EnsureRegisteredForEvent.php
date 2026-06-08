<?php

namespace App\Http\Middleware;

use App\Models\Event;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRegisteredForEvent
{
    public function handle(Request $request, Closure $next): Response
    {
        $event = $request->route('event');

        if (! $event instanceof Event) {
            return $next($request);
        }

        $registrationId = session('registration.'.$event->id);

        if ($registrationId === null) {
            return redirect()
                ->route('events.register.create', $event)
                ->with('error', 'Please register for this event before using Q&A.');
        }

        $request->attributes->set('event_registration_id', $registrationId);

        return $next($request);
    }
}
