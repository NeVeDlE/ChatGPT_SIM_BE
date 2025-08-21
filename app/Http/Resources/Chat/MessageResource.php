<?php

namespace App\Http\Resources\Chat;

use Illuminate\Http\Resources\Json\JsonResource;

class MessageResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'chat_id' => $this->chat_id,
            'user_id' => $this->user_id,
            'role' => $this->role,
            'content' => $this->content,
            'status' => $this->status,
            'parent_id' => $this->parent_id,
            'root_id' => $this->root_id,
            'depth' => $this->depth,
            'metadata' => $this->metadata,
            'created_at' => $this->created_at,
        ];
    }
}
