<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SendChatMessageRequest;
use App\Models\FormField;
use App\Services\DialogflowService;
use Illuminate\Http\JsonResponse;

class ChatController extends Controller
{
    public function __construct(private readonly DialogflowService $dialogflow) {}

    public function send(SendChatMessageRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $sessionId = $validated['session_id'];
        $message = $validated['message'];
        $context = $this->buildContext('registration');

        try {
            $result = $this->dialogflow->chat($sessionId, $message, $context);
        } catch (\RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 502);
        }

        return response()->json($result);
    }

    public function sendInterview(SendChatMessageRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $sessionId = $validated['session_id'];
        $message = $validated['message'];

        $context = $this->buildContext('interview');
        $context['submission_id'] = $validated['submission_id'] ?? null;

        try {
            $result = $this->dialogflow->chat($sessionId, $message, $context);
        } catch (\RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 502);
        }

        return response()->json($result);
    }

    public function history(string $sessionId): JsonResponse
    {
        return response()->json([
            'session_id' => $sessionId,
            'messages' => $this->dialogflow->history($sessionId),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildContext(string $mode): array
    {
        $fields = FormField::query()->active()->ordered()->get();

        return [
            'mode' => $mode,
            'form' => $fields->map(fn (FormField $f) => [
                'name' => $f->name,
                'label' => $f->label,
                'type' => $f->type->value,
                'required' => $f->required,
            ])->all(),
        ];
    }
}
