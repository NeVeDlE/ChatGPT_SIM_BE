<?php

namespace App\Services\Chat;

use App\Models\Chat\Chat;
use App\Models\Chat\Message;
use App\Models\User\User;
use http\Exception\InvalidArgumentException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class MessageService
{
    public function createMessage(Chat $chat, ?User $author, array $payload): Message {
        return DB::transaction(function () use ($chat, $author, $payload) {
            $parent = null;
            if (!empty($payload['parent_id'])) {
                $parent = Message::where('chat_id', $chat->id)->findOrFail($payload['parent_id']);
            }

            $content = $payload['content'];
            if (is_string($content)) { $content = [['type'=>'text','value'=>$content]]; }

            $role = $payload['role'] ?? 'user';
            if ($role === 'user' && !$author) {
                throw new \InvalidArgumentException('User role requires authenticated author.');
            }

            $depth   = $parent ? $parent->depth + 1 : 0;
            $root_id = $parent ? ($parent->root_id ?? $parent->id) : null;

            $msg = new Message([
                'chat_id'   => $chat->id,
                'user_id'   => $author?->id,
                'role'      => $role,
                'content'   => $content,
                'status'    => $payload['status'] ?? 'sent',
                'parent_id' => $parent?->id,
                'root_id'   => $root_id,
                'depth'     => $depth,
                'metadata'  => Arr::get($payload, 'metadata'),
            ]);
            $msg->save();

            if (!$root_id) { $msg->root_id = $msg->id; $msg->save(); }

            return $msg->fresh(['children','parent']);
        });
    }
}
