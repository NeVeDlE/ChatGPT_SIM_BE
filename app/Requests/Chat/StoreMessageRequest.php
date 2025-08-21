<?php

namespace App\Requests\Chat;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'role' => ['required', Rule::in(['user', 'assistant', 'system', 'tool'])],
            'content' => ['required'], // accepts string or array — normalize in controller
            'parent_id' => ['nullable', 'integer', 'exists:messages,id'],
            'status' => ['nullable', Rule::in(['sent', 'edited', 'regenerated', 'draft'])],
            'metadata' => ['nullable', 'array'],
        ];
    }
}
