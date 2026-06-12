<?php

namespace App\Enums;

enum FieldType: string
{
    case Text = 'text';
    case Email = 'email';
    case Password = 'password';
    case Tel = 'tel';
    case Url = 'url';
    case Number = 'number';
    case Textarea = 'textarea';
    case Select = 'select';
    case Checkbox = 'checkbox';

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $c) => $c->value, self::cases());
    }

    public function inputType(): string
    {
        return match ($this) {
            self::Textarea => 'textarea',
            self::Select => 'select',
            self::Checkbox => 'checkbox',
            default => 'input',
        };
    }
}
