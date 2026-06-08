<?php

namespace App\Http\Controllers;

use App\Dao\EventRegistrationDao;
use App\Models\Event;
use App\Services\BoothToolService;
use App\Services\DialogflowToolContextService;
use App\Services\EventToolService;
use App\Services\VisitorProfileToolService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DialogflowToolController extends Controller
{
    public function __construct(
        private readonly DialogflowToolContextService $dialogflowToolContextService,
        private readonly EventRegistrationDao $eventRegistrationDao,
        private readonly EventToolService $eventToolService,
        private readonly BoothToolService $boothToolService,
        private readonly VisitorProfileToolService $visitorProfileToolService,
    ) {}

    public function eventInfoBySession(string $sessionKey): JsonResponse
    {
        return $this->eventInfoForSession($sessionKey, 'getEventInfo');
    }

    public function listBoothsBySession(string $sessionKey): JsonResponse
    {
        return $this->listBoothsForSession($sessionKey, 'listBooths');
    }

    public function searchBoothsBySession(Request $request, string $sessionKey): JsonResponse
    {
        $validated = $request->validate([
            'query' => 'required|string|max:255',
        ]);

        $event = $this->resolveEventBySession($sessionKey, 'searchBooth');
        if ($event instanceof JsonResponse) {
            return $event;
        }

        return response()->json(
            $this->boothToolService->searchBooths($event, $validated['query']),
        );
    }

    public function visitorProfileBySession(string $sessionKey): JsonResponse
    {
        Log::info('Dialogflow tool request (session)', [
            'tool' => 'getVisitorProfile',
            'session_key' => $sessionKey,
            'path' => request()->path(),
            'query' => request()->query(),
        ]);

        $context = $this->dialogflowToolContextService->resolveContext($sessionKey);

        if ($context === null) {
            Log::warning('Dialogflow tool session context not found', [
                'tool' => 'getVisitorProfile',
                'session_key' => $sessionKey,
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Session context not found. Bind session_key to $session.params.df_session_key.',
                'session_key' => $sessionKey,
            ], 404);
        }

        $event = Event::query()->find($context['event_id']);

        if ($event === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Event not found for session.',
                'session_key' => $sessionKey,
            ], 404);
        }

        $registration = $this->eventRegistrationDao->findForEvent(
            $context['registration_id'],
            $context['event_id'],
        );

        return response()->json(
            $this->visitorProfileToolService->getVisitorProfile($event, $registration),
        );
    }

    private function eventInfoForSession(string $sessionKey, string $tool): JsonResponse
    {
        $event = $this->resolveEventBySession($sessionKey, $tool);
        if ($event instanceof JsonResponse) {
            return $event;
        }

        return response()->json($this->eventToolService->getEventInfo($event));
    }

    private function listBoothsForSession(string $sessionKey, string $tool): JsonResponse
    {
        $event = $this->resolveEventBySession($sessionKey, $tool);
        if ($event instanceof JsonResponse) {
            return $event;
        }

        return response()->json($this->boothToolService->listBooths($event));
    }

    private function resolveEventBySession(string $sessionKey, string $tool): Event|JsonResponse
    {
        Log::info('Dialogflow tool request (session)', [
            'tool' => $tool,
            'session_key' => $sessionKey,
            'path' => request()->path(),
            'query' => request()->query(),
        ]);

        $event = $this->dialogflowToolContextService->resolveEvent($sessionKey);

        if ($event === null) {
            Log::warning('Dialogflow tool session context not found', [
                'tool' => $tool,
                'session_key' => $sessionKey,
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Session context not found. Bind session_key to $session.params.df_session_key.',
                'session_key' => $sessionKey,
            ], 404);
        }

        return $event;
    }
}
