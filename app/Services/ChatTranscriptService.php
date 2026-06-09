<?php

namespace App\Services;

use App\Dao\QaMessageDao;
use App\Models\QaMessage;

class ChatTranscriptService
{
    public function __construct(
        private readonly QaMessageDao $qaMessageDao,
    ) {}

    public function buildFromSessionId(string $sessionId): string
    {
        $registrationId = $this->parseRegistrationId($sessionId);

        if ($registrationId === null) {
            return $this->mockTranscript();
        }

        $messages = $this->qaMessageDao->listByRegistration($registrationId);

        if ($messages->isEmpty()) {
            return $this->mockTranscript();
        }

        return $messages
            ->map(fn (QaMessage $message) => sprintf(
                '%s: %s',
                $message->role === 'user' ? 'Visitor' : 'Agent',
                $message->display_content,
            ))
            ->implode("\n");
    }

    private function parseRegistrationId(string $sessionId): ?int
    {
        if (! str_starts_with($sessionId, 'reg-')) {
            return null;
        }

        $id = substr($sessionId, 4);

        return is_numeric($id) ? (int) $id : null;
    }

    private function mockTranscript(): string
    {
        return <<<'TRANSCRIPT'
Visitor: I'm interested in organic food suppliers and export logistics for my retail chain.
Agent: Welcome! We have several organic food booths in Hall B and export logistics partners in Hall C.
Visitor: What buying programs do you offer for corporate buyers?
Agent: We offer VIP passes, B2B matching, and product showcase tours for corporate visitors.
TRANSCRIPT;
    }
}
