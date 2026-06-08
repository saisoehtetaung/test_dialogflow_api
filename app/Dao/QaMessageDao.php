<?php

namespace App\Dao;

use App\Models\QaMessage;
use Illuminate\Database\Eloquent\Collection;

class QaMessageDao
{
    /**
     * @return Collection<int, QaMessage>
     */
    public function listByRegistration(int $registrationId): Collection
    {
        return QaMessage::query()
            ->where('event_registration_id', $registrationId)
            ->orderBy('created_at')
            ->get();
    }

    public function saveExchange(int $registrationId, string $userMessage, string $agentMessage): void
    {
        QaMessage::query()->create([
            'event_registration_id' => $registrationId,
            'role' => 'user',
            'content' => $userMessage,
        ]);

        QaMessage::query()->create([
            'event_registration_id' => $registrationId,
            'role' => 'agent',
            'content' => $agentMessage,
        ]);
    }

    public function saveAgentMessage(int $registrationId, string $content): void
    {
        QaMessage::query()->create([
            'event_registration_id' => $registrationId,
            'role' => 'agent',
            'content' => $content,
        ]);
    }

    /**
     * @return Collection<int, QaMessage>
     */
    public function listRecentByRegistration(int $registrationId, int $limit = 6): Collection
    {
        return QaMessage::query()
            ->where('event_registration_id', $registrationId)
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get()
            ->sortBy('created_at')
            ->values();
    }

    public function countByRegistration(int $registrationId): int
    {
        return QaMessage::query()
            ->where('event_registration_id', $registrationId)
            ->count();
    }
}
