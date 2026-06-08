<?php

namespace App\Services;

use App\Models\Event;
use Illuminate\Support\Facades\Cache;

class DialogflowToolContextService
{
    private const CACHE_PREFIX = 'df_tool_ctx:';

    public function register(string $sessionKey, int $eventId, string $eventSlug, int $registrationId): void
    {
        Cache::put($this->cacheKey($sessionKey), [
            'event_id' => $eventId,
            'event_slug' => $eventSlug,
            'registration_id' => $registrationId,
        ], now()->addHours(4));
    }

    /**
     * @return array{event_id: int, event_slug: string, registration_id: int}|null
     */
    public function resolveContext(string $sessionKey): ?array
    {
        $context = Cache::get($this->cacheKey($sessionKey));

        if (! is_array($context) || ! isset($context['event_id'], $context['registration_id'])) {
            return null;
        }

        return [
            'event_id' => (int) $context['event_id'],
            'event_slug' => (string) ($context['event_slug'] ?? ''),
            'registration_id' => (int) $context['registration_id'],
        ];
    }

    public function resolveEvent(string $sessionKey): ?Event
    {
        $context = $this->resolveContext($sessionKey);

        if ($context === null) {
            return null;
        }

        return Event::query()->find($context['event_id']);
    }

    private function cacheKey(string $sessionKey): string
    {
        return self::CACHE_PREFIX.$sessionKey;
    }
}
