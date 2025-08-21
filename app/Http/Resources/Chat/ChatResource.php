<?php

namespace App\Http\Resources\Chat;

use Illuminate\Http\Resources\Json\JsonResource;

class ChatResource extends JsonResource {
    public function toArray($request): array {
        return [
            'id'            => $this->id,
            'title'         => $this->title,
            'model'         => $this->model,
            'system_prompt' => $this->system_prompt,
            'archived_at'   => $this->archived_at,
            'created_at'    => $this->created_at,
            'updated_at'    => $this->updated_at,
        ];
    }
}
