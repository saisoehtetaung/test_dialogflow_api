<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesConciergeErrors;
use App\Models\Event;
use App\Services\QaChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class QaChatController extends Controller
{
    use HandlesConciergeErrors;

    public function __construct(
        private readonly QaChatService $qaChatService,
    ) {}

    public function show(Event $event, Request $request): View
    {
        $data = $this->qaChatService->getChatPageData($event, $request);

        return view('qa.chat', $data);
    }

    public function start(Request $request, Event $event): JsonResponse
    {
        try {
            $result = $this->qaChatService->startConversation($event, $request);
        } catch (RuntimeException $e) {
            return $this->conciergeErrorResponse($e);
        } catch (Throwable $e) {
            return $this->unexpectedErrorResponse($e);
        }

        return response()->json($result);
    }

    public function ask(Request $request, Event $event): JsonResponse
    {
        $validated = $request->validate([
            'question' => 'required|string|max:4096',
        ]);

        try {
            $result = $this->qaChatService->ask($event, $request, $validated['question']);
        } catch (RuntimeException $e) {
            return $this->conciergeErrorResponse($e);
        } catch (Throwable $e) {
            return $this->unexpectedErrorResponse($e);
        }

        return response()->json($result);
    }
}
