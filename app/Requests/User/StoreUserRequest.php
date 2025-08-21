<?php

namespace App\Requests\User;

use Illuminate\Foundation\Http\FormRequest;


class StoreUserRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'name' => 'required|string|min:3',
            'password' => 'nullable|min:8|max:26',
            'role' => 'nullable|exists:roles,name',
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'unique:users,phone'],
            'gender' => 'nullable|string|in:male,female',
            'avatar' => 'nullable|file|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'birthday' => 'nullable|date',
        ];
    }

}
