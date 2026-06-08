<?php

namespace App\Services;

use App\Dao\QaMessageDao;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Support\ChatResponseCleaner;

class VisitorProfileToolService
{
    public function __construct(
        private readonly QaMessageDao $qaMessageDao,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function getVisitorProfile(Event $event, EventRegistration $registration, int $recentLimit = 10): array
    {
        $messageCount = $this->qaMessageDao->countByRegistration($registration->id);
        $recentMessages = $this->qaMessageDao->listRecentByRegistration($registration->id, $recentLimit);

        return [
            'visitor' => [
                'name' => $registration->name,
                'occupation' => $registration->occupation ?? '',
            ],
            'event' => [
                'event_id' => $event->id,
                'name' => $event->name,
                'slug' => $event->slug,
            ],
            'recent_messages' => $recentMessages->map(static fn ($message) => [
                'role' => $message->role,
                'content' => ChatResponseCleaner::stripInternalContext($message->content),
            ])->values()->all(),
            'message_count' => $messageCount,
            'is_new_conversation' => $messageCount === 0,
        ];
    }
}
