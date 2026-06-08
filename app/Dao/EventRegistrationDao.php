<?php

namespace App\Dao;

use App\Models\EventRegistration;

class EventRegistrationDao
{
    public function findForEvent(int $registrationId, int $eventId): EventRegistration
    {
        return EventRegistration::query()
            ->where('id', $registrationId)
            ->where('event_id', $eventId)
            ->firstOrFail();
    }
}
