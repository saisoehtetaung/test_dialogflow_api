<?php

namespace Database\Factories;

use App\Enums\BoothStatus;
use App\Models\Booth;
use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booth>
 */
class BoothFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'code' => strtoupper(fake()->unique()->bothify('B-##??')),
            'name' => 'Booth '.fake()->word(),
            'description' => fake()->sentence(),
            'status' => BoothStatus::Available,
        ];
    }
}
