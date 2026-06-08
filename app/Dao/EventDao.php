<?php

namespace App\Dao;

use App\Models\Event;

class EventDao
{
    public function findById(int $eventId): Event
    {
        return Event::query()->findOrFail($eventId);
    }

    public function findBySlug(string $slug): Event
    {
        return Event::query()->where('slug', $slug)->firstOrFail();
    }
}
