<?php

namespace App\Dao;

use App\Support\ChatResponseCleaner;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Dialogflow CX v3 detectIntent API ကို ခေါ်ယူသည် (HTTP + response parsing).
 */
class DialogflowCxDao
{
    public function __construct(
        private readonly GoogleAuthDao $googleAuthDao,
    ) {}

    /**
     * @param  array<string, mixed>  $sessionParameters
     * @return array<string, mixed>
     */
    public function detectIntent(
        string $sessionId,
        string $message,
        string $languageCode,
        array $sessionParameters = [],
    ): array {
        $projectId = $this->googleAuthDao->projectId();
        $location = config('services.google_dialogflow.location', 'global');
        $agentId = config('services.google_dialogflow.agent_id');

        if (empty($agentId)) {
            throw new RuntimeException('Dialogflow is not configured. Set GOOGLE_DIALOGFLOW_AGENT_ID in .env.');
        }

        $url = $this->buildDetectIntentUrl($projectId, $location, $agentId, $sessionId);

        $queryParams = [
            'timeZone' => config('app.timezone', 'UTC'),
        ];

        $playbook = $this->playbookResourceName($projectId, $location, $agentId);
        if ($playbook !== null) {
            $queryParams['currentPlaybook'] = $playbook;
        }

        if ($sessionParameters !== []) {
            // CX v3: session params must use queryParams.parameters (not sessionParameters).
            $queryParams['parameters'] = $this->formatParameters($sessionParameters);
        }

        $payload = [
            'queryInput' => [
                'text' => [
                    'text' => $message,
                ],
                'languageCode' => $languageCode,
            ],
            'queryParams' => $queryParams,
        ];

        Log::debug('Dialogflow CX detectIntent request', [
            'session_id' => $sessionId,
            'current_playbook' => $queryParams['currentPlaybook'] ?? null,
            'parameters' => $queryParams['parameters'] ?? [],
        ]);

        try {
            $response = $this->googleAuthDao->httpClient()->post($url, $payload);
        } catch (ConnectionException $e) {
            Log::error('Dialogflow CX detectIntent connection failed', [
                'session_id' => $sessionId,
                'error' => $e->getMessage(),
            ]);

            throw new RuntimeException('Dialogflow request timed out. Please try again.');
        }

        if ($response->failed()) {
            Log::error('Dialogflow CX detectIntent failed', [
                'status' => $response->status(),
                'body' => $response->json() ?? $response->body(),
            ]);

            $errorMessage = config('app.debug')
                ? ($response->json('error.message') ?? $response->body())
                : 'Dialogflow API request failed.';

            throw new RuntimeException($errorMessage);
        }

        $data = $response->json();

        Log::debug('Dialogflow CX detectIntent session params in response', [
            'parameters' => $data['queryResult']['parameters'] ?? null,
            'response_type' => $data['responseType'] ?? null,
            'generativeInfo' => $data['queryResult']['generativeInfo'] ?? null,
            'text' => $data['queryResult']['text'] ?? null,
        ]);

        return $data;
    }

    /**
     * CX v3 queryParams.parameters — google.protobuf.Struct (fields + Value types).
     *
     * @param  array<string, mixed>  $parameters
     * @return array{fields: array<string, array<string, mixed>>}
     */
    private function formatParameters(array $parameters): array
    {
        $fields = [];

        foreach ($parameters as $key => $value) {
            if (is_int($value) || is_float($value)) {
                $fields[$key] = ['numberValue' => $value];
            } elseif (is_bool($value)) {
                $fields[$key] = ['boolValue' => $value];
            } elseif (is_string($value)) {
                $fields[$key] = ['stringValue' => $value];
            } elseif ($value !== null) {
                $fields[$key] = ['stringValue' => (string) $value];
            }
        }

        return ['fields' => $fields];
    }

    private function playbookResourceName(string $projectId, string $location, string $agentId): ?string
    {
        $playbookId = config('services.google_dialogflow.playbook_id');

        if (! is_string($playbookId) || trim($playbookId) === '') {
            return null;
        }

        return sprintf(
            'projects/%s/locations/%s/agents/%s/playbooks/%s',
            $projectId,
            $location,
            $agentId,
            trim($playbookId),
        );
    }

    public function extractAnswer(array $data): string
    {
        $queryResult = $data['queryResult'] ?? [];
        $parts = [];

        // CX v3: responseMessages[].text.text[] မှ text ယူသည်
        foreach ($queryResult['responseMessages'] ?? [] as $message) {
            foreach ($message['text']['text'] ?? [] as $text) {
                if (is_string($text) && trim($text) !== '') {
                    $parts[] = trim($text);
                }
            }
        }

        if ($parts !== []) {
            return ChatResponseCleaner::stripInternalContext(implode("\n", $parts));
        }

        // Generative / data store agent များအတွက် fallback path
        $signals = $queryResult['dataStoreConnectionSignals'] ?? [];

        $answer = $signals['answer'] ?? '';
        if (is_string($answer) && trim($answer) !== '') {
            return ChatResponseCleaner::stripInternalContext(trim($answer));
        }

        foreach ($signals['answerParts'] ?? [] as $part) {
            $text = $part['text'] ?? '';
            if (is_string($text) && trim($text) !== '') {
                $parts[] = trim($text);
            }
        }

        return ChatResponseCleaner::stripInternalContext(implode("\n", $parts));
    }

    private function buildDetectIntentUrl(
        string $projectId,
        string $location,
        string $agentId,
        string $sessionId,
    ): string {
        // global location အတွက် host format က regional ထက် ကွဲသည်
        $host = $location === 'global'
            ? 'https://dialogflow.googleapis.com'
            : "https://{$location}-dialogflow.googleapis.com";

        $session = sprintf(
            'projects/%s/locations/%s/agents/%s/sessions/%s',
            $projectId,
            $location,
            $agentId,
            $sessionId,
        );

        return "{$host}/v3/{$session}:detectIntent";
    }
}
