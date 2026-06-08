<?php

namespace App\Services;

use App\Dao\DialogflowCxDao;
use RuntimeException;

class AiConciergeService
{
    public function __construct(
        private readonly DialogflowCxDao $dialogflowCxDao,
    ) {}

    /**
     * @param  array<string, mixed>  $sessionParameters
     */
    public function sendMessage(
        string $sessionId,
        string $message,
        string $languageCode = 'en',
        array $sessionParameters = [],
    ): string {
        $data = $this->dialogflowCxDao->detectIntent(
            $sessionId,
            $message,
            $languageCode,
            $sessionParameters,
        );
        $answer = $this->dialogflowCxDao->extractAnswer($data);

        // Human escalation / endInteraction — empty text; QaChatService handles fallback
        if ($answer === '') {
            $event = $data['queryResult']['match']['event'] ?? null;
            logger()->warning('AiConciergeService empty playbook response', [
                'session_id' => $sessionId,
                'match_event' => $event,
                'execution_summary' => $data['queryResult']['parameters']['execution_summary']
                    ?? $data['queryResult']['match']['parameters']['execution_summary']
                    ?? null,
            ]);
        }

        return $answer;
    }
}
