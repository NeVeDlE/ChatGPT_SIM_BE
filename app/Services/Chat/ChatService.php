<?php

namespace App\Services\Chat;

use App\Models\Chat\Chat;
use App\Models\User\User;

class ChatService
{
    public function create(User $owner, array $data): Chat
    {
        return Chat::create([
            'user_id' => $owner->id,
            'title' => $data['title'] ?? null,
            'model' => $data['model'] ?? null,
            'system_prompt' => $data['system_prompt'] ?? null,
        ]);
    }
}
