<?php

namespace App\Models;

use App\Enums\FieldType;
use Database\Factories\FormFieldFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'label', 'type', 'help_text', 'required', 'max_length', 'options', 'order', 'is_active'])]
class FormField extends Model
{
    /** @use HasFactory<FormFieldFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'type' => FieldType::class,
            'required' => 'boolean',
            'is_active' => 'boolean',
            'options' => 'array',
            'max_length' => 'integer',
            'order' => 'integer',
        ];
    }

    /** @param  Builder<FormField>  $query */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** @param  Builder<FormField>  $query */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('order')->orderBy('id');
    }

    /** @return array<int, array<string, mixed>> */
    public function normalizedOptions(): array
    {
        return collect($this->options ?? [])
            ->map(fn ($opt) => is_array($opt) ? $opt : ['value' => $opt, 'label' => (string) $opt])
            ->all();
    }
}
