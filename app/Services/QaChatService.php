<?php

namespace App\Services;

use App\Dao\EventRegistrationDao;
use App\Dao\QaMessageDao;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Support\ChatResponseCleaner;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use RuntimeException;

class QaChatService
{
    public function __construct(
        private readonly AiConciergeService $aiConciergeService,
        private readonly DialogflowToolContextService $dialogflowToolContextService,
        private readonly EventRegistrationDao $eventRegistrationDao,
        private readonly QaChatToolFallbackService $qaChatToolFallbackService,
        private readonly QaMessageDao $qaMessageDao,
    ) {}

    /**
     * @return array{event: Event, registration: EventRegistration, messages: Collection<int, \App\Models\QaMessage>, sessionId: string}
     */
    public function getChatPageData(Event $event, Request $request): array
    {
        $registration = $this->resolveRegistration($event, $request);
        $sessionId = $this->dialogflowSessionId($registration->id);

        $this->registerToolContext($sessionId, $event, $registration->id);

        return [
            'event' => $event,
            'registration' => $registration,
            'messages' => $this->qaMessageDao->listByRegistration($registration->id),
            'sessionId' => $sessionId,
        ];
    }

    /**
     * @return array{started: bool, message?: string, session_id: string}
     */
    public function startConversation(Event $event, Request $request): array
    {
        $registration = $this->resolveRegistration($event, $request);
        $sessionId = $this->dialogflowSessionId($registration->id);
        $messageCount = $this->qaMessageDao->countByRegistration($registration->id);

        if ($messageCount > 0) {
            return [
                'started' => false,
                'session_id' => $sessionId,
            ];
        }

        $this->registerToolContext($sessionId, $event, $registration->id);

        $answer = $this->resolveAgentAnswer(
            $event,
            $registration,
            $sessionId,
            '__conversation_start__',
            '__conversation_start__',
            $this->buildSessionParameters($sessionId, $event, $registration, 0),
            isStart: true,
            messageCount: 0,
        );

        $this->qaMessageDao->saveAgentMessage($registration->id, $answer);

        return [
            'started' => true,
            'message' => $answer,
            'session_id' => $sessionId,
        ];
    }

    /**
     * @return array{question: string, answer: string, session_id: string}
     */
    public function ask(Event $event, Request $request, string $question): array
    {
        $registration = $this->resolveRegistration($event, $request);
        $sessionId = $this->dialogflowSessionId($registration->id);
        $messageCount = $this->qaMessageDao->countByRegistration($registration->id);

        $this->registerToolContext($sessionId, $event, $registration->id);

        $answer = $this->resolveAgentAnswer(
            $event,
            $registration,
            $sessionId,
            $question,
            $question,
            $this->buildSessionParameters($sessionId, $event, $registration, $messageCount),
            messageCount: $messageCount,
        );

        $this->qaMessageDao->saveExchange($registration->id, $question, $answer);

        return [
            'question' => $question,
            'answer' => $answer,
            'session_id' => $sessionId,
        ];
    }

    /**
     * @return array<string, int|string>
     */
    private function buildSessionParameters(
        string $sessionId,
        Event $event,
        EventRegistration $registration,
        int $messageCount,
    ): array {
        return [
            'df_session_key' => $sessionId,
            'event_id' => (int) $event->id,
            'event_slug' => (string) $event->slug,
            'occupation' => (string) ($registration->occupation ?? ''),
            'visitor_name' => (string) $registration->name,
            'message_count' => $messageCount,
            'is_new_conversation' => $messageCount === 0 ? 'true' : 'false',
        ];
    }

    /**
     * @param  array<string, int|string>  $sessionParameters
     */
    private function resolveAgentAnswer(
        Event $event,
        EventRegistration $registration,
        string $sessionId,
        string $question,
        string $agentMessage,
        array $sessionParameters,
        bool $isStart = false,
        int $messageCount = 0,
    ): string {
        try {
            $answer = $this->aiConciergeService->sendMessage(
                $sessionId,
                $agentMessage,
                config('services.google_dialogflow.language_code', 'en'),
                $sessionParameters,
            );
        } catch (RuntimeException $e) {
            if ($this->isDialogflowUnavailable($e)) {
                logger()->warning('QaChatService Dialogflow unavailable, using fallback', [
                    'session_id' => $sessionId,
                    'question' => $question,
                    'error' => $e->getMessage(),
                ]);

                return $this->resolveUnavailableAnswer($event, $registration, $question, $isStart);
            }

            throw $e;
        }

        $answer = ChatResponseCleaner::stripInternalContext($answer);
        $answer = ChatResponseCleaner::stripEchoedUserQuery($answer, $question);

        if ($isStart && $this->qaChatToolFallbackService->isWeakAnswer($answer)) {
            return $this->buildFallbackGreeting($registration, $event);
        }

        $fallback = $this->qaChatToolFallbackService->resolveAnswer($event, $question);
        if ($fallback !== null) {
            $reason = $this->resolveFallbackReason($question, $answer, $messageCount);
            if ($reason !== null) {
                logger()->info('QaChatService tool fallback used', [
                    'session_id' => $sessionId,
                    'question' => $question,
                    'reason' => $reason,
                ]);

                return $fallback;
            }
        }

        if (trim($answer) === '') {
            logger()->warning('QaChatService empty answer after Dialogflow', [
                'session_id' => $sessionId,
                'question' => $question,
            ]);

            if ($fallback !== null) {
                return $fallback;
            }

            return $this->resolveUnavailableAnswer($event, $registration, $question, $isStart);
        }

        if ($this->qaChatToolFallbackService->isWeakAnswer($answer)) {
            if ($fallback !== null) {
                return $fallback;
            }

            return 'Could not retrieve information. Please type your question and try again.';
        }

        return $answer;
    }

    private function resolveFallbackReason(string $question, string $answer, int $messageCount): ?string
    {
        if (trim($answer) === '') {
            return 'empty_playbook_response';
        }

        if ($this->qaChatToolFallbackService->shouldReplacePlaybookAnswer($question, $answer)) {
            return 'post_response_tool_or_weak_factual';
        }

        if ($this->qaChatToolFallbackService->isWeakAnswer($answer)) {
            return 'weak_playbook_answer';
        }

        if ($messageCount > 1 && $this->isRepeatedGreeting($answer)) {
            return 'repeated_greeting';
        }

        return null;
    }

    private function isRepeatedGreeting(string $answer): bool
    {
        $markers = ['မင်္ဂလာပါ', 'ကြိုဆိုပါ', 'ဝမ်းသာပါတယ်', 'ဝမ်းသာပါ', 'Glad you came', 'Welcome to'];

        foreach ($markers as $marker) {
            if (mb_stripos($answer, $marker) !== false) {
                return true;
            }
        }

        return false;
    }

    private function resolveUnavailableAnswer(
        Event $event,
        EventRegistration $registration,
        string $question,
        bool $isStart,
    ): string {
        if ($isStart) {
            return $this->buildFallbackGreeting($registration, $event);
        }

        $fallback = $this->qaChatToolFallbackService->resolveAnswer($event, $question);
        if ($fallback !== null) {
            return $fallback;
        }

        return 'The assistant is temporarily unavailable. Please try again in a moment.';
    }

    private function isDialogflowUnavailable(RuntimeException $e): bool
    {
        $message = strtolower($e->getMessage());

        return str_contains($message, 'timed out')
            || str_contains($message, 'temporarily unavailable')
            || str_contains($message, 'connection');
    }

    private function buildFallbackGreeting(EventRegistration $registration, Event $event): string
    {
        $name = $registration->name;
        $occupation = $registration->occupation ?? 'visitor';
        $eventName = $event->name;

        $interestHint = match ($occupation) {
            'Company executives/directors', 'Corporate investors' => 'VIP passes and B2B matching services',
            'student' => 'management seminars and career booths',
            'Full-time investor' => 'product samples and the Product Showcase zone',
            'Sole proprietor' => 'export logistics and business opportunities',
            default => 'special services for event visitors',
        };

        return sprintf(
            'Hello %s! Welcome to %s. You are registered as a %s. I can help you explore the event and its booths. Are you interested in %s?',
            $name,
            $eventName,
            $occupation,
            $interestHint,
        );
    }

    private function registerToolContext(string $sessionId, Event $event, int $registrationId): void
    {
        $this->dialogflowToolContextService->register(
            $sessionId,
            (int) $event->id,
            (string) $event->slug,
            $registrationId,
        );
    }

    private function resolveRegistration(Event $event, Request $request): EventRegistration
    {
        $registrationId = $request->attributes->get('event_registration_id')
            ?? session('registration.'.$event->id);

        return $this->eventRegistrationDao->findForEvent((int) $registrationId, $event->id);
    }

    private function dialogflowSessionId(int $registrationId): string
    {
        // Dialogflow session ID max length 36; registration-based stable ID
        return substr('reg-'.$registrationId, 0, 36);
    }
}
