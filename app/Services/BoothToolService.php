<?php

namespace App\Services;

use App\Dao\BoothDao;
use App\Models\Booth;
use App\Models\Event;

class BoothToolService
{
    public function __construct(
        private readonly BoothDao $boothDao,
    ) {}

    /**
     * @return array{event_id: int, booths: list<array<string, mixed>>}
     */
    public function listBooths(Event $event): array
    {
        return [
            'event_id' => $event->id,
            'booths' => $this->boothDao
                ->listByEvent($event->id)
                ->map(fn (Booth $booth) => $this->formatBooth($event, $booth))
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array{event_id: int, query: string, count: int, booths: list<array<string, mixed>>}
     */
    public function searchBooths(Event $event, string $query): array
    {
        $booths = $this->boothDao->searchByEvent($event->id, $query);

        return [
            'event_id' => $event->id,
            'query' => trim($query),
            'count' => $booths->count(),
            'booths' => $booths
                ->map(fn (Booth $booth) => $this->formatBooth($event, $booth))
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatBooth(Event $event, Booth $booth): array
    {
        return [
            'event_id' => $event->id,
            'name' => $booth->name,
            'code' => $booth->code,
            'floor_zone' => $booth->floor_zone,
            'description' => $booth->description,
            'featured_products' => $booth->featured_products,
        ];
    }
}
