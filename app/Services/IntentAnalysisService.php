<?php

namespace App\Services;

use App\Dao\VisitorIntentDao;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class IntentAnalysisService
{
    private const ANALYST_PROMPT = 'You are an expert sales analyst. Analyze the provided exhibition visitor chat transcript. Extract their exact intent, motivation, and interests. You MUST output ONLY a valid JSON object with the following schema: { "top_interests": ["str1", "str2", "str3"], "interest_matrix_percentages": {"Category1": 50, "Category2": 30, "Category3": 20}, "visit_purpose": "string", "buying_stage": "string", "key_topics_inquired": ["str1", "str2"], "overall_summary": "string" }. Do not include markdown formatting like ```json.';

    public function __construct(
        private readonly VisitorIntentDao $visitorIntentDao,
    ) {}

    /**
     * @return array{
     *     top_interests: array<int, string>,
     *     interest_matrix_percentages: array<string, int|float>,
     *     visit_purpose: string,
     *     buying_stage: string,
     *     key_topics_inquired: array<int, string>,
     *     overall_summary: string
     * }
     */
    public function analyzeTranscript(string $sessionId, string $chatTranscript): array
    {
        $apiKey = config('services.google_gemini.api_key');
        $model = config('services.google_gemini.model', 'gemini-1.5-flash');
        $timeout = (int) config('services.google_gemini.timeout_seconds', 60);

        if (! is_string($apiKey) || $apiKey === '') {
            throw new RuntimeException('Gemini is not configured. Set GOOGLE_GEMINI_API_KEY in .env.');
        }

        $url = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
            $model,
        );

        $prompt = self::ANALYST_PROMPT."\n\nChat transcript:\n".$chatTranscript;

        try {
            $response = Http::acceptJson()
                ->timeout($timeout)
                ->withQueryParameters(['key' => $apiKey])
                ->post($url, [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $prompt],
                            ],
                        ],
                    ],
                ]);
        } catch (ConnectionException $e) {
            Log::error('Gemini generateContent connection failed', [
                'session_id' => $sessionId,
                'error' => $e->getMessage(),
            ]);

            throw new RuntimeException('Gemini request timed out. Please try again.');
        }

        if ($response->failed()) {
            Log::error('Gemini generateContent failed', [
                'session_id' => $sessionId,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new RuntimeException('Gemini analysis failed. Please try again.');
        }

        $rawText = data_get($response->json(), 'candidates.0.content.parts.0.text');

        if (! is_string($rawText) || trim($rawText) === '') {
            throw new RuntimeException('Gemini returned no analysis text.');
        }

        $parsed = $this->parseAnalysisJson($rawText);
        $this->visitorIntentDao->upsertBySessionId($sessionId, $parsed);

        return $parsed;
    }

    /**
     * @return array{
     *     top_interests: array<int, string>,
     *     interest_matrix_percentages: array<string, int|float>,
     *     visit_purpose: string,
     *     buying_stage: string,
     *     key_topics_inquired: array<int, string>,
     *     overall_summary: string
     * }
     */
    private function parseAnalysisJson(string $rawText): array
    {
        $cleaned = trim($rawText);
        $cleaned = preg_replace('/^```(?:json)?\s*/i', '', $cleaned) ?? $cleaned;
        $cleaned = preg_replace('/\s*```$/', '', $cleaned) ?? $cleaned;

        $decoded = json_decode(trim($cleaned), true);

        if (! is_array($decoded)) {
            throw new RuntimeException('Gemini returned invalid JSON for intent analysis.');
        }

        $requiredKeys = [
            'top_interests',
            'interest_matrix_percentages',
            'visit_purpose',
            'buying_stage',
            'key_topics_inquired',
            'overall_summary',
        ];

        foreach ($requiredKeys as $key) {
            if (! array_key_exists($key, $decoded)) {
                throw new RuntimeException('Gemini JSON is missing required field: '.$key);
            }
        }

        return [
            'top_interests' => array_values(array_map('strval', (array) $decoded['top_interests'])),
            'interest_matrix_percentages' => (array) $decoded['interest_matrix_percentages'],
            'visit_purpose' => (string) $decoded['visit_purpose'],
            'buying_stage' => (string) $decoded['buying_stage'],
            'key_topics_inquired' => array_values(array_map('strval', (array) $decoded['key_topics_inquired'])),
            'overall_summary' => (string) $decoded['overall_summary'],
        ];
    }
}
