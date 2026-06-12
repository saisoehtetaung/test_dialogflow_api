<?php

namespace App\Services;

use Google\ApiCore\ApiException;
use Google\ApiCore\ValidationException;
use Google\Cloud\Dialogflow\Cx\V3\Client\SessionsClient;
use Google\Cloud\Dialogflow\Cx\V3\DetectIntentRequest;
use Google\Cloud\Dialogflow\Cx\V3\DetectIntentResponse;
use Throwable;

/**
 * Thin wrapper around `Google\Cloud\Dialogflow\Cx\V3\Client\SessionsClient`.
 *
 * Accepts a per-agent `location` and `credentials_path` so that the same
 * service can talk to multiple Dialogflow agents (e.g. a registration
 * agent and a separate interview agent) without sharing config state.
 */
class DialogflowAgent
{
    public function __construct(
        public ?SessionsClient $client = null,
        private readonly ?string $location = null,
        private readonly ?string $credentialsPath = null,
    ) {}

    public function detectIntent(DetectIntentRequest $request): DetectIntentResponse
    {
        return $this->client()->detectIntent($request);
    }

    public function close(): void
    {
        try {
            $this->client()->close();
        } catch (Throwable) {
            // best effort
        }
    }

    private function client(): SessionsClient
    {
        if ($this->client) {
            return $this->client;
        }

        $options = [
            'apiEndpoint' => $this->apiEndpoint(),
        ];

        $path = $this->resolveCredentialsPath();
        if ($path !== null) {
            $options['credentials'] = $path;
        }

        $this->client = new SessionsClient($options);

        return $this->client;
    }

    private function resolveCredentialsPath(): ?string
    {
        $path = (string) ($this->credentialsPath ?? '');
        if ($path === '') {
            return null;
        }
        if ($this->isAbsolute($path)) {
            return $path;
        }
        return base_path($path);
    }

    private function isAbsolute(string $path): bool
    {
        return $path !== '' && (
            $path[0] === '/' || $path[0] === '\\' ||
            (strlen($path) >= 3 && $path[1] === ':' && ($path[2] === '/' || $path[2] === '\\'))
        );
    }

    private function apiEndpoint(): string
    {
        $location = (string) ($this->location ?? 'global');
        $endpoint = $location === 'global'
            ? 'dialogflow.googleapis.com'
            : "{$location}-dialogflow.googleapis.com";

        return $endpoint.':443';
    }
}
