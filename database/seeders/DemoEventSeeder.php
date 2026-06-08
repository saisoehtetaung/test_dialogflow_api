<?php

namespace Database\Seeders;

use App\Models\Booth;
use App\Models\Event;
use Illuminate\Database\Seeder;

class DemoEventSeeder extends Seeder
{
    public function run(): void
    {
        $event = Event::query()->firstOrCreate(
            ['slug' => 'demo-tech-expo'],
            [
                'name' => 'Demo Tech Expo',
                'description' => 'Annual technology exhibition with vendor booths and product demos.',
                'venue' => 'Yangon Convention Center',
                'starts_at' => now()->addDays(7),
                'ends_at' => now()->addDays(9),
            ],
        );

        $booths = [
            [
                'name' => 'Q-Pass AI',
                'code' => 'A-01',
                'floor_zone' => 'Hall A',
                'description' => 'AI solutions and event Q&A assistants.',
            ],
            [
                'name' => 'Cloud Services',
                'code' => 'B-12',
                'floor_zone' => 'Hall B',
                'description' => 'GCP and Dialogflow integrations.',
            ],
        ];

        foreach ($booths as $booth) {
            Booth::query()->firstOrCreate(
                ['event_id' => $event->id, 'code' => $booth['code']],
                $booth,
            );
        }
    }
}
