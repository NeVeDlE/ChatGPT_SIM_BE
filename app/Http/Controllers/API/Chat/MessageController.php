<?php

namespace App\Http\Controllers\API\Chat;

use App\Http\Resources\Chat\MessageResource;
use App\Models\Chat\Chat;
use App\Models\Chat\Message;
use App\Requests\Chat\StoreMessageRequest;
use App\Services\Chat\MessageService;
use App\Services\LLM\GroqClient;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MessageController
{
    public function __construct(
        private MessageService $svc
    ) {}

    public function list(Request $req, Chat $chat)
    {
        $msgs = $chat->messages()->orderBy('created_at')->get();
        return MessageResource::collection($msgs);
    }

    public function tree(Request $req, Chat $chat)
    {
        $msgs = $chat->messages()->orderBy('created_at')->get();
        return response()->json($this->buildTree($msgs));
    }





    /**
     * Edit a message by forking a new one from the old (linked-list style).
     */
    public function edit(StoreMessageRequest $req, Chat $chat, Message $message)
    {
        abort_unless($message->chat_id === $chat->id, 404);

        $payload = $req->validated();
        $payload['parent_id'] = $message->id;
        $payload['status']    = 'edited';
        $author = $payload['role'] === 'user' ? $req->user() : null;

        $msg = $this->svc->createMessage($chat, $author, $payload);
        return new MessageResource($msg);
    }

    /**
     * "Regenerate" (non-streaming placeholder kept for compatibility).
     * Prefer POST /messages/stream with from_id = $message->id to stream a new answer.
     */
    public function regenerate(Request $req, Chat $chat, Message $message)
    {
        abort_unless($message->chat_id === $chat->id, 404);

        $content = $req->get('content', '…regenerated assistant reply…');
        $msg = $this->svc->createMessage($chat, null, [
            'role'      => 'assistant',
            'content'   => $content,
            'parent_id' => $message->id,
            'status'    => 'regenerated',
        ]);

        return new MessageResource($msg);
    }

    public function pathToRoot(Request $req, Chat $chat, Message $message)
    {
        abort_unless($message->chat_id === $chat->id, 404);

        $path = collect();
        $node = $message;
        while ($node) {
            $path->prepend($node);
            $node = $node->parent;
        }
        return MessageResource::collection($path);
    }

    private function buildTree(Collection $messages): array
    {
        $byId = $messages->keyBy('id');
        $tree = [];
        foreach ($byId as $m) {
            $m->childrenNodes = [];
        }

        foreach ($byId as $m) {
            if ($m->parent_id && $byId->has($m->parent_id)) {
                $byId[$m->parent_id]->childrenNodes[] = $m;
            } else {
                $tree[] = $m;
            }
        }

        $map = function ($node) use (&$map) {
            return [
                'id'         => $node->id,
                'role'       => $node->role,
                'content'    => $node->content,
                'status'     => $node->status,
                'depth'      => $node->depth,
                'created_at' => $node->created_at,
                'children'   => array_map($map, $node->childrenNodes),
            ];
        };

        return array_map($map, $tree);
    }

    // --- helpers for streaming ---

    private function buildHistoryForProvider(Chat $chat, ?Message $parent): array
    {
        $history = [];

        // If Chat has system_prompt column, include it (safe if missing)
        if (property_exists($chat, 'system_prompt') || isset($chat->system_prompt)) {
            if (!empty($chat->system_prompt)) {
                $history[] = ['role'=>'system','content'=>$chat->system_prompt];
            }
        }

        // path-to-root from parent node
        $path = $this->collectPathToRoot($parent);
        foreach ($path as $m) {
            $history[] = [
                'role'    => $m->role, // 'user' | 'assistant' | 'system'
                'content' => $this->partsToString($m->content),
            ];
        }

        return $history;
    }

    private function collectPathToRoot(?Message $node): Collection
    {
        $path = collect();
        while ($node) {
            $path->prepend($node);
            $node = $node->parent;
        }
        return $path;
    }

    private function partsToString($content): string
    {
        if (is_string($content)) return $content;
        if (is_array($content)) {
            return collect($content)->map(function ($p) {
                return is_array($p) ? ($p['value'] ?? '') : (string)$p;
            })->implode('');
        }
        return '';
    }
}
