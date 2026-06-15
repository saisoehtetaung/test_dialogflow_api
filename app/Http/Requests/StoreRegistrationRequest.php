<?php

namespace App\Http\Requests;

use App\Models\FormField;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var array<int, FormField> $fields */
        $fields = FormField::query()->active()->ordered()->get();

        $rules = [];

        foreach ($fields as $field) {
            $fieldRules = [];

            if ($field->required) {
                $fieldRules[] = 'required';
            } else {
                $fieldRules[] = 'nullable';
            }

            $fieldRules[] = match ($field->type->value) {
                'email' => 'email:rfc',
                'number' => 'numeric',
                'url' => 'url',
                'checkbox' => 'boolean',
                default => 'string',
            };

            if ($field->type !== 'checkbox' && $field->max_length) {
                $fieldRules[] = 'max:'.$field->max_length;
            }

            if ($field->type->value === 'select' && is_array($field->options) && count($field->options) > 0) {
                $values = array_map(
                    fn ($opt) => is_array($opt) ? ($opt['value'] ?? null) : $opt,
                    $field->options
                );
                $fieldRules[] = Rule::in($values);
            }

            $rules["data.{$field->name}"] = $fieldRules;
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => 'The :attribute field is required.',
            'email' => 'Please enter a valid email address.',
            'url' => 'Please enter a valid URL.',
            'numeric' => 'Please enter a number.',
            'max' => 'The :attribute may not be longer than :max characters.',
            'in' => 'Please choose a valid option.',
            'boolean' => 'Invalid value.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attrs = [];
        foreach (FormField::query()->active()->ordered()->get() as $field) {
            $attrs["data.{$field->name}"] = strtolower($field->label);
        }

        return $attrs;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $data = (array) $this->input('data', []);

            foreach ($data as $key => $value) {
                if (! is_string($key)) {
                    continue;
                }
                if (! FormField::query()->where('name', $key)->exists()) {
                    $validator->errors()->add("data.{$key}", 'Unknown form field.');
                }
            }
        });
    }
}
