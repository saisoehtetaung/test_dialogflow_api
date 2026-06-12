<?php

namespace Database\Factories;

use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->sentence(3);

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->bothify('###'),
            'description' => fake()->paragraph(),
            'location' => fake()->city().', '.fake()->country(),
            'starts_at' => fake()->dateTimeBetween('+1 week', '+1 year'),
            'ends_at' => fake()->dateTimeBetween('+1 year', '+2 years'),
            'status' => EventStatus::Draft,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (): array => ['status' => EventStatus::Published]);
    }
}
