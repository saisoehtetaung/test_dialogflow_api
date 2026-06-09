<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesConciergeErrors;
use App\Services\ChatTranscriptService;
use App\Services\IntentAnalysisService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class AiIntentController extends Controller
{
    use HandlesConciergeErrors;

    public function __construct(
        private readonly ChatTranscriptService $chatTranscriptService,
        private readonly IntentAnalysisService $intentAnalysisService,
    ) {}

    public function analyze(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'session_id' => 'required|string|max:36',
        ]);

        try {
            $sessionId = $validated['session_id'];
            $chatTranscript = $this->chatTranscriptService->buildFromSessionId($sessionId);
            $analysis = $this->intentAnalysisService->analyzeTranscript($sessionId, $chatTranscript);

            return response()->json([
                'session_id' => $sessionId,
                ...$analysis,
            ]);
        } catch (RuntimeException $e) {
            return $this->conciergeErrorResponse($e);
        } catch (Throwable $e) {
            return $this->unexpectedErrorResponse($e);
        }
    }
}
