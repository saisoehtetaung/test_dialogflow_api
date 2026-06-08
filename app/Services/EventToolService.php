<?php

namespace App\Services;

use App\Models\Event;

class EventToolService
{
    /**
     * @return array<string, mixed>
     */
    public function getEventInfo(Event $event): array
    {
        return [
            'event_id' => $event->id,
            'name' => $event->name,
            'short_name' => $event->short_name,
            'edition' => $event->edition,
            'organizer' => $event->organizer,
            'slug' => $event->slug,
            'venue' => $event->venue,
            'venue_address' => $event->venue_address,
            'opening_hours' => $event->opening_hours,
            'contact_phone' => $event->contact_phone,
            'contact_email' => $event->contact_email,
            'registration_url' => $event->registration_url,
            'vip_registration_url' => $event->vip_registration_url,
            'seminar_url' => $event->seminar_url,
            'expected_exhibitors' => $event->expected_exhibitors,
            'expected_products' => $event->expected_products,
            'participating_regions' => $event->participating_regions,
            'starts_at' => $event->starts_at?->toIso8601String(),
            'ends_at' => $event->ends_at?->toIso8601String(),
            'description' => $event->description,
        ];
    }
}
