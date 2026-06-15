<?php

namespace App\Services;

use App\Enums\ChatRole;
use App\Models\ChatMessage;
use Google\ApiCore\ApiException;
use Google\ApiCore\ValidationException;
use Google\Auth\ApplicationDefaultCredentials;
use Google\Cloud\Dialogflow\Cx\V3\Client\SessionsClient;
use Google\Cloud\Dialogflow\Cx\V3\DetectIntentRequest;
use Google\Cloud\Dialogflow\Cx\V3\QueryInput;
use Google\Cloud\Dialogflow\Cx\V3\QueryParameters;
use Google\Cloud\Dialogflow\Cx\V3\QueryResult;
use Google\Cloud\Dialogflow\Cx\V3\ResponseMessage;
use Google\Cloud\Dialogflow\Cx\V3\TextInput;
use Google\Protobuf\Exception;
use Google\Protobuf\NullValue;
use Google\Protobuf\Struct;
use Google\Protobuf\Value;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Chat service backed by the official `google/cloud-dialogflow-cx` client.
 *
 * Authentication uses Application Default Credentials (ADC). Provide credentials
 * via one of:
 *   - `GOOGLE_APPLICATION_CREDENTIALS` env var pointing to a service-account JSON file, or
 *   - Workload Identity / GCE metadata / `gcloud auth application-default login` on the host.
 *
 * The agent itself (and its Playbook + data store) is configured in the
 * Dialogflow CX console. The Playbook is invoked automatically by the agent
 * based on its flow configuration — we just call `detectIntent` and let CX route.
 */
class DialogflowService
{
    public function __construct(private readonly ?DialogflowAgent $defaultAgent = null) {}

    /**
     * Build a fresh agent for the given mode, so the location and
     * credentials path can differ between e.g. registration and interview agents.
     */
    private function agentFor(string $mode): DialogflowAgent
    {
        // If an agent was injected (e.g. by tests), reuse it for any mode so
        // both the registration and interview chat paths can be mocked from
        // a single test seam.
        if ($this->defaultAgent !== null) {
            return $this->defaultAgent;
        }

        $cfg = $this->resolveAgentConfig($mode);

        return new DialogflowAgent(
            client: null,
            location: $cfg['location'],
            credentialsPath: $cfg['credentials_path'],
        );
    }

    /**
     * @param  array<string, mixed>  $context  Session-level parameters (e.g. form schema).
     * @return array{content: string, session_id: string, citations: array<int, mixed>, intent: ?string}
     *
     * @throws \RuntimeException when the API is not configured or returns an error.
     */
    public function chat(string $sessionId, string $message, array $context = []): array
    {
        $sessionId = $sessionId !== '' ? $sessionId : (string) Str::uuid();

        $mode = (string) ($context['mode'] ?? 'registration');
        $submissionId = isset($context['submission_id']) ? (int) $context['submission_id'] : null;
        $agentConfig = $this->resolveAgentConfig($mode);

        ChatMessage::create([
            'session_id' => $sessionId,
            'submission_id' => $submissionId,
            'mode' => $mode,
            'role' => ChatRole::User,
            'content' => $message,
        ]);

        if (! $this->isConfigured($mode)) {
            $reply = $this->unconfiguredReply($mode);

            ChatMessage::create([
                'session_id' => $sessionId,
                'submission_id' => $submissionId,
                'mode' => $mode,
                'role' => ChatRole::Assistant,
                'content' => $reply,
                'metadata' => ['stub' => true],
            ]);

            return [
                'content' => $reply,
                'session_id' => $sessionId,
                'citations' => [],
                'intent' => null,
            ];
        }

        try {
            $sessionName = SessionsClient::sessionName(
                $agentConfig['project_id'],
                $agentConfig['location'],
                $agentConfig['agent_id'],
                $sessionId,
            );

            $textInput = (new TextInput)
                ->setText($message);

            $queryInput = (new QueryInput)
                ->setText($textInput)
                ->setLanguageCode($agentConfig['language_code']);

            $queryParams = (new QueryParameters)
                ->setTimeZone((string) config('app.timezone'));

            if (filled($context)) {
                $queryParams->setParameters($this->toStruct($context));
            }

            $request = (new DetectIntentRequest)
                ->setSession($sessionName)
                ->setQueryInput($queryInput)
                ->setQueryParams($queryParams);

            $response = $this->agentFor($mode)->detectIntent($request);
            $result = $response->getQueryResult();

            $answer = $this->extractReply($result->getResponseMessages());
            $citations = $this->extractCitations($result);

            ChatMessage::create([
                'session_id' => $sessionId,
                'submission_id' => $submissionId,
                'mode' => $mode,
                'role' => ChatRole::Assistant,
                'content' => $answer,
                'metadata' => [
                    'intent' => $result->getIntent()?->getDisplayName(),
                    'match_confidence' => $result->getIntentDetectionConfidence(),
                    'citations' => $citations,
                ],
            ]);

            return [
                'content' => $answer,
                'session_id' => $sessionId,
                'citations' => $citations,
                'intent' => $result->getIntent()?->getDisplayName(),
            ];
        } catch (ApiException $e) {
            Log::error('Dialogflow API error', [
                'session_id' => $sessionId,
                'status' => $e->getCode(),
                'message' => $e->getMessage(),
            ]);

            throw new \RuntimeException(
                'The AI assistant is temporarily unavailable (Dialogflow: '.$e->getStatus().').',
                previous: $e,
            );
        } catch (ValidationException|Exception $e) {
            Log::error('Dialogflow validation/protobuf error', [
                'session_id' => $sessionId,
                'message' => $e->getMessage(),
            ]);

            throw new \RuntimeException('The AI assistant encountered an invalid response.', previous: $e);
        } catch (Throwable $e) {
            Log::error('Dialogflow unexpected error', [
                'session_id' => $sessionId,
                'message' => $e->getMessage(),
            ]);

            throw new \RuntimeException('The AI assistant encountered an unexpected error.', previous: $e);
        } finally {
            try {
                $this->agentFor($mode)->close();
            } catch (Throwable) {
                // best effort; don't mask the original error
            }
        }
    }

    public function isConfigured(string $mode = 'registration'): bool
    {
        $cfg = $this->resolveAgentConfig($mode);

        if (! (bool) $cfg['project_id']) {
            return false;
        }
        if (! (bool) $cfg['agent_id']) {
            return false;
        }

        return $this->hasCredentials($cfg);
    }

    /**
     * Surface the reason the service is not configured (for error replies).
     */
    public function configurationIssue(string $mode = 'registration'): ?string
    {
        $cfg = $this->resolveAgentConfig($mode);

        if (! (bool) $cfg['project_id']) {
            return "GOOGLE_CLOUD_PROJECT_ID is not set for the {$mode} agent.";
        }
        if (! (bool) $cfg['agent_id']) {
            return "GOOGLE_DIALOGFLOW_AGENT_ID is not set for the {$mode} agent.";
        }

        $path = $this->resolveCredentialsPath($cfg);
        if ($path !== null && ! is_readable($path)) {
            return "Service-account key file is not readable: {$path}";
        }

        try {
            $creds = new ApplicationDefaultCredentials(getenv('GOOGLE_APPLICATION_CREDENTIALS') ?: null);
            $creds->fetchAccessToken();
        } catch (Throwable $e) {
            return 'ADC error: '.$e->getMessage();
        }

        return null;
    }

    /**
     * @return array<int, array{role: string, content: string}>
     */
    public function history(string $sessionId, int $limit = 50, ?int $submissionId = null, ?string $mode = null): array
    {
        return ChatMessage::query()
            ->where('session_id', $sessionId)
            ->when($submissionId !== null, fn ($q) => $q->where('submission_id', $submissionId))
            ->when($mode !== null, fn ($q) => $q->where('mode', $mode))
            ->orderBy('id')
            ->limit($limit)
            ->get(['role', 'content'])
            ->map(fn (ChatMessage $m) => ['role' => $m->role->value, 'content' => $m->content])
            ->all();
    }

    /**
     * @return array{project_id: string, location: string, agent_id: string, language_code: string, credentials_path: string}
     */
    private function resolveAgentConfig(string $mode): array
    {
        if ($mode === 'interview' && filled(config('services.dialogflow.interview.agent_id'))) {
            return [
                'project_id' => (string) config('services.dialogflow.interview.project_id'),
                'location' => (string) config('services.dialogflow.interview.location', 'global'),
                'agent_id' => (string) config('services.dialogflow.interview.agent_id'),
                'language_code' => (string) config('services.dialogflow.interview.language_code', 'en'),
                'credentials_path' => (string) config('services.dialogflow.interview.credentials_path', ''),
            ];
        }

        return [
            'project_id' => (string) config('services.dialogflow.project_id'),
            'location' => (string) config('services.dialogflow.location', 'global'),
            'agent_id' => (string) config('services.dialogflow.agent_id'),
            'language_code' => (string) config('services.dialogflow.language_code', 'en'),
            'credentials_path' => (string) config('services.dialogflow.credentials_path', ''),
        ];
    }

    /**
     * @param  array{credentials_path: string}  $cfg
     */
    private function hasCredentials(array $cfg): bool
    {
        // Explicit path in config wins; resolve relative paths against the project base.
        $path = $this->resolveCredentialsPath($cfg);
        if ($path !== null) {
            return is_readable($path);
        }

        if (getenv('GOOGLE_APPLICATION_CREDENTIALS') !== false && getenv('GOOGLE_APPLICATION_CREDENTIALS') !== '') {
            return true;
        }

        try {
            $creds = new ApplicationDefaultCredentials;

            return $creds->fetchAccessToken() !== null;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * @param  array{credentials_path: string}  $cfg
     */
    private function resolveCredentialsPath(array $cfg): ?string
    {
        $path = (string) ($cfg['credentials_path'] ?? '');
        if ($path === '') {
            return null;
        }

        // If it's already absolute, use as-is; otherwise resolve against the project base.
        return $this->isAbsolutePath($path)
            ? $path
            : base_path($path);
    }

    private function isAbsolutePath(string $path): bool
    {
        // Unix-style absolute, or Windows drive-letter.
        return $path !== '' && (
            $path[0] === '/' || $path[0] === '\\' ||
            (strlen($path) >= 3 && $path[1] === ':' && ($path[2] === '/' || $path[2] === '\\'))
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function toStruct(array $data): Struct
    {
        $struct = new Struct;
        $fields = [];
        foreach ($data as $key => $value) {
            $fields[(string) $key] = $this->toValue($value);
        }
        $struct->setFields($fields);

        return $struct;
    }

    private function toValue(mixed $value): Value
    {
        $v = new Value;
        if (is_array($value)) {
            $v->setStructValue($this->toStruct($value));
        } elseif (is_bool($value)) {
            $v->setBoolValue($value);
        } elseif (is_int($value) || is_float($value)) {
            $v->setNumberValue($value);
        } elseif ($value === null) {
            $v->setNullValue(NullValue::NULL_VALUE);
        } else {
            $v->setStringValue((string) $value);
        }

        return $v;
    }

    /**
     * @param  iterable<ResponseMessage>  $messages
     */
    private function extractReply(iterable $messages): string
    {
        $parts = [];
        foreach ($messages as $message) {
            if ($text = $message->getText()) {
                foreach ($text->getText() as $line) {
                    $parts[] = (string) $line;
                }
            } elseif ($payload = $message->getPayload()) {
                $parts[] = '['.json_encode($payload->getFields()).']';
            }
        }

        return trim(implode("\n", $parts));
    }

    /**
     * @return array<int, mixed>
     */
    private function extractCitations(QueryResult $result): array
    {
        $diag = $result->getDiagnosticInfo()?->getFields() ?? [];
        foreach (['data-store-citations', 'citations', 'matched-knowledge-corpus'] as $key) {
            if (isset($diag[$key])) {
                return [$diag[$key]];
            }
        }

        return [];
    }

    private function unconfiguredReply(string $mode = 'registration'): string
    {
        $issue = $this->configurationIssue($mode);

        return $issue === null
            ? 'The AI assistant is not configured yet.'
            : "The AI assistant is not configured: {$issue}";
    }
}
