<?php

namespace App\Http\Controllers\API\Chat;

use App\Http\Controllers\Controller;
use App\Http\Resources\Chat\ChatResource;
use App\Models\Chat\Chat;
use App\Requests\Chat\RenameChatRequest;
use App\Requests\Chat\StoreChatRequest;
use App\Services\Chat\ChatService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ChatController extends Controller
{
    public function __construct(private ChatService $svc)
    {
    }

    public function index(Request $req)
    {
        $chats = $req->user()->chats()->latest()->paginate($req->get('per_page', 20));
        return paginatedResponse( ChatResource::collection($chats), Response::HTTP_OK, __('responses.success'));
    }

    public function store(StoreChatRequest $req)
    {
        $chat = $this->svc->create($req->user(), $req->validated());
        return new ChatResource($chat);
    }

    public function show(Request $req, Chat $chat)
    {

        $chat->load(['messages' => fn($q) => $q->orderBy('created_at')]);
        return new ChatResource($chat);
    }

    public function rename(RenameChatRequest $req, Chat $chat)
    {

        $chat->update(['title' => $req->title]);
        return new ChatResource($chat);
    }

    public function archive(Request $req, Chat $chat)
    {

        $chat->update(['archived_at' => now()]);
        return response()->json(['message' => 'Archived']);
    }

    public function destroy(Request $req, Chat $chat)
    {

        $chat->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
