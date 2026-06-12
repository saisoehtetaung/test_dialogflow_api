<?php

namespace Database\Factories;

use App\Enums\ChatRole;
use App\Models\ChatMessage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ChatMessage>
 */
class ChatMessageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'session_id' => Str::uuid()->toString(),
            'role' => ChatRole::User,
            'content' => fake()->sentence(),
            'metadata' => null,
        ];
    }
}
