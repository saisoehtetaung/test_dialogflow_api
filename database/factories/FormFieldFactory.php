<?php

namespace Database\Factories;

use App\Enums\FieldType;
use App\Models\FormField;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<FormField>
 */
class FormFieldFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = Str::slug(fake()->unique()->words(2, true), '_');
        $name = preg_replace('/^[^a-z]+/', 'a', $name) ?? $name;

        return [
            'name' => $name,
            'label' => ucwords(str_replace('_', ' ', $name)),
            'type' => FieldType::Text,
            'help_text' => null,
            'required' => false,
            'max_length' => 255,
            'options' => null,
            'order' => 0,
            'is_active' => true,
        ];
    }

    public function required(): static
    {
        return $this->state(fn (): array => ['required' => true]);
    }

    public function ofType(FieldType $type, ?array $options = null): static
    {
        return $this->state(fn (): array => [
            'type' => $type,
            'options' => $options,
        ]);
    }
}
