<?php

namespace Database\Seeders;

use App\Enums\BoothStatus;
use App\Enums\EventStatus;
use App\Models\Booth;
use App\Models\Event;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $event = Event::updateOrCreate(
            ['slug' => 'demo-expo-2026'],
            [
                'name' => 'Demo Expo 2026',
                'description' => 'A sample event for development. Edit or delete it from the admin.',
                'location' => 'Tokyo, Japan',
                'starts_at' => now()->addMonths(2),
                'ends_at' => now()->addMonths(2)->addDays(3),
                'status' => EventStatus::Published,
            ]
        );

        foreach (['A-01', 'A-02', 'B-01', 'B-02'] as $code) {
            Booth::updateOrCreate(
                ['event_id' => $event->id, 'code' => $code],
                [
                    'name' => "Booth $code",
                    'description' => null,
                    'status' => BoothStatus::Available,
                ]
            );
        }
    }
}
