<?php

namespace App\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $userId = $this->route('user');

        return [
            'name' => 'sometimes|string|min:3',
            'password' => 'nullable|min:8|max:26',
            'role' => 'nullable|exists:roles,name',
            'email' => [
                'sometimes', 'email', Rule::unique('users', 'email')->ignore($userId),
            ],
            'phone' => [
                'sometimes', Rule::unique('users', 'phone')->ignore($userId),
            ],
            'gender' => 'sometimes|nullable|string|in:male,female',
            'avatar' => 'nullable|file|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'birthday' => 'sometimes|date',
            'search_history'=>'sometimes|string',
        ];
    }


}
