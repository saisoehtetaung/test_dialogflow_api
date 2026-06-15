<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SendChatMessageRequest;
use App\Models\FormField;
use App\Services\DialogflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

        // The interview chat is always tied to a specific submission, otherwise
        // session memory in the agent and persisted messages would bleed across
        // submissions. Refuse the request up-front so we never silently share.
        if (! isset($validated['submission_id'])) {
            return response()->json([
                'message' => 'A submission_id is required for the interview chat.',
                'errors' => ['submission_id' => ['The submission_id field is required.']],
            ], 422);
        }

        $sessionId = $validated['session_id'];
        $message = $validated['message'];

        $context = $this->buildContext('interview');
        $context['submission_id'] = $validated['submission_id'];

        try {
            $result = $this->dialogflow->chat($sessionId, $message, $context);
        } catch (\RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 502);
        }

        return response()->json($result);
    }

    public function history(Request $request, string $sessionId): JsonResponse
    {
        $validated = $request->validate([
            'submission_id' => ['nullable', 'integer', 'exists:form_submissions,id'],
            'mode' => ['nullable', 'string', 'in:registration,interview'],
        ]);

        return response()->json([
            'session_id' => $sessionId,
            'messages' => $this->dialogflow->history(
                $sessionId,
                submissionId: $validated['submission_id'] ?? null,
                mode: $validated['mode'] ?? null,
            ),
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
