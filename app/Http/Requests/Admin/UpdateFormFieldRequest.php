<?php

namespace App\Http\Requests\Admin;

use App\Enums\FieldType;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFormFieldRequest extends FormRequest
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
        $fieldId = $this->route('formField')?->getKey();

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-z][a-z0-9_]*$/',
                Rule::unique('form_fields', 'name')->ignore($fieldId),
            ],
            'label' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(FieldType::class)],
            'help_text' => ['nullable', 'string', 'max:255'],
            'required' => ['boolean'],
            'max_length' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'options' => ['nullable', 'array'],
            'options.*' => ['required', 'string', 'max:255'],
            'options_text' => ['nullable', 'string'],
            'order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $type = $this->input('type');
            $rawOptions = $this->input('options_text') ?? $this->input('options');
            $hasOptions = filled($rawOptions) && (! is_string($rawOptions) || trim($rawOptions) !== '');

            if ($type === FieldType::Select->value && ! $hasOptions) {
                $validator->errors()->add('options_text', 'Select fields must have at least one option.');
            }

            if ($type !== FieldType::Select->value && $hasOptions) {
                $validator->errors()->add('options_text', 'Only select fields can have options.');
            }
        });
    }
}
