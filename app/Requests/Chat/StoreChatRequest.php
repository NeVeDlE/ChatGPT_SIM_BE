<?php

namespace App\Requests\Chat;

use Illuminate\Foundation\Http\FormRequest;
class StoreChatRequest extends FormRequest {
    public function authorize(): bool { return true; }
    public function rules(): array {
        return [
            'title'         => ['nullable','string','max:200'],
            'model'         => ['nullable','string','max:100'],
            'system_prompt' => ['nullable','string','max:20000'],
        ];
    }
}
