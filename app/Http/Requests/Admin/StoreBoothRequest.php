<?php

namespace App\Http\Requests\Admin;

use App\Enums\BoothStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBoothRequest extends FormRequest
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
        return [
            'event_id' => ['required', 'integer', 'exists:events,id'],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('booths', 'code')->where('event_id', $this->input('event_id')),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['required', Rule::enum(BoothStatus::class)],
        ];
    }
}
