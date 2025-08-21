<?php

namespace App\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'sometimes|string|min:3',
            'email' => [
                'required',
                'email',
                Rule::unique('users', 'email')->ignore($this->user()->id),
            ],
            'phone' => [
                'nullable',
                Rule::unique('users', 'phone')->ignore($this->user()->id),
            ],
            'gender' => 'nullable|in:male,female',
            'birthday' => 'nullable|date',
            'search_history'=>'sometimes|string',
        ];
    }
}

