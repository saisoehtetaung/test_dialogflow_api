<?php

namespace App\Http\Requests\Admin;

use App\Enums\BoothStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBoothRequest extends FormRequest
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
        $boothId = $this->route('booth')?->getKey();
        $eventId = $this->input('event_id') ?? $this->route('booth')?->event_id;

        return [
            'event_id' => ['required', 'integer', 'exists:events,id'],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('booths', 'code')
                    ->where('event_id', $eventId)
                    ->ignore($boothId),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['required', Rule::enum(BoothStatus::class)],
        ];
    }
}
