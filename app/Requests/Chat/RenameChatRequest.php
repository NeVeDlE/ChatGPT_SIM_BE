<?php

namespace App\Requests\Chat;
use Illuminate\Foundation\Http\FormRequest;

class RenameChatRequest extends FormRequest {
    public function authorize(): bool { return true; }
    public function rules(): array {
        return ['title' => ['required','string','max:200']];
    }
}
