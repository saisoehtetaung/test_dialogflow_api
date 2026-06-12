<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendChatMessageRequest extends FormRequest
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
            'session_id' => ['required', 'string', 'max:64'],
            'message' => ['required', 'string', 'max:4000'],
            'context' => ['nullable', 'array'],
            'submission_id' => ['nullable', 'integer', 'exists:form_submissions,id'],
        ];
    }
}
