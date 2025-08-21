<?php

namespace App\Http\Controllers\API\Chat\LLM;

use App\Http\Controllers\Controller;
use App\Models\Chat\Chat;
use App\Models\Chat\Message;
use App\Services\Chat\LLM\GroqClient;
use App\Services\Chat\MessageService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GenerationController extends Controller
{
    public function __construct(
        private GroqClient $groq,
        private MessageService $messages
    ) {}

    // ---------- PUBLIC ENDPOINTS ----------

    // Create a new USER message (optional) and stream an ASSISTANT reply under it
    // POST /api/chats/{chat}/messages/stream
    // body: { prompt?: string, from_id?: int, temperature?: number }
    public function stream(Request $req, Chat $chat): StreamedResponse
    {
        $validated = $this->validateRequest($req);
        $from = $this->resolveFrom($chat, $validated['from_id'] ?? null);

        // Optional: create a new USER node if prompt is provided (new question or edited text)
        if (!empty($validated['prompt'])) {
            $from = $this->messages->createMessage($chat, $req->user(), [
                'role'      => 'user',
                'content'   => $validated['prompt'],
                'parent_id' => $from?->id,
                'status'    => 'sent',
            ]);
        }

        return $this->startStream($chat, $from, $validated['temperature'] ?? 0.7);
    }

    // EDIT: create a new USER node under {message} with provided prompt, then stream ASSISTANT
    // POST /api/chats/{chat}/messages/{message}/edit/stream
    public function editStream(Request $req, Chat $chat, Message $message): StreamedResponse
    {
        abort_unless($message->chat_id === $chat->id, 404);

        $validated = $req->validate([
            'prompt'      => ['required','string','max:20000'],
            'temperature' => ['nullable','numeric','min:0','max:2'],
        ]);

        $editedUser = $this->messages->createMessage($chat, $req->user(), [
            'role'      => 'user',
            'content'   => $validated['prompt'],
            'parent_id' => $message->id,
            'status'    => 'edited',
        ]);

        return $this->startStream($chat, $editedUser, $validated['temperature'] ?? 0.7);
    }

    // REGENERATE: stream a fresh ASSISTANT child under {message}
    // POST /api/chats/{chat}/messages/{message}/regenerate/stream
    public function regenerateStream(Request $req, Chat $chat, Message $message): StreamedResponse
    {
        abort_unless($message->chat_id === $chat->id, 404);

        $validated =$req->validate( [
            'temperature' => ['nullable','numeric','min:0','max:2'],
        ]);

        return $this->startStream($chat, $message, $validated['temperature'] ?? 0.7);
    }

    private function startStream(Chat $chat, ?Message $from, float $temperature): StreamedResponse
    {
        if (app()->bound('debugbar')) { try { app('debugbar')->disable(); } catch (\Throwable $e) {} }
        @ini_set('zlib.output_compression', '0');
        @ini_set('output_buffering', 'off');
        @ini_set('implicit_flush', '1');
        ignore_user_abort(true);
        set_time_limit(0);

        // Draft message to stream into
        $assistant = $this->messages->createMessage($chat, null, [
            'role'      => 'assistant',
            'content'   => [['type'=>'text','value'=>'']],
            'parent_id' => $from?->id,
            'status'    => 'draft',
            'metadata'  => ['provider'=>'groq','model'=>config('llm.groq.model')],
        ]);

        // Build history
        $history = [];
        if (!empty($chat->system_prompt)) {
            $history[] = ['role'=>'system','content'=>$chat->system_prompt];
        }
        foreach ($this->pathToRoot($assistant->parent) as $m) {
            $history[] = ['role'=>$m->role, 'content'=>$this->partsToString($m->content)];
        }

        $response = new StreamedResponse(function () use ($history, $temperature, $assistant) {
            // 1) Clear any active output buffers from middleware, etc.
            while (ob_get_level() > 0) { @ob_end_flush(); }
            @ob_implicit_flush(1);

            // 2) SSE prelude: comment + 2KB padding -> forces proxies/clients to flush immediately
            echo ": sse-preamble\n";
            echo ':' . str_repeat(' ', 2048) . "\n\n";
            @flush();

            $send = function (array $payload) {
                echo 'data: ' . json_encode($payload, JSON_UNESCAPED_UNICODE) . "\n\n";
                @flush();
            };

            $lastPingAt = time();
            $ping = function () use (&$lastPingAt) {
                if (time() - $lastPingAt >= 20) {
                    echo ": ping\n\n";
                    @flush();
                    $lastPingAt = time();
                }
            };

            $full = '';
// Kick a tiny token immediately so you see something even if Groq is slow/unreachable
            echo "data: " . json_encode(['type'=>'delta','data'=>'…']) . "\n\n";
            @flush();

            try {
                $body = app(\App\Services\Chat\LLM\GroqClient::class)
                    ->streamChat($history, ['temperature' => $temperature]);

                $buf = '';
                while (!$body->eof()) {
                    $chunk = $body->read(16384);
                    if ($chunk === '') { $ping(); usleep(10000); continue; }
                    $buf .= $chunk;

                    // Split on CRLFCRLF or LFLF
                    while (true) {
                        $posCRLF = strpos($buf, "\r\n\r\n");
                        $posLF   = strpos($buf, "\n\n");
                        $match   = $posCRLF !== false ? ['p'=>$posCRLF,'l'=>4]
                            : ($posLF !== false   ? ['p'=>$posLF,  'l'=>2] : null);
                        if (!$match) break;

                        $event = substr($buf, 0, $match['p']);
                        $buf   = substr($buf, $match['p'] + $match['l']);

                        foreach (preg_split('/\r?\n/', $event) as $line) {
                            $line = ltrim($line);
                            if (stripos($line, 'data: ') !== 0) continue;

                            $data = trim(substr($line, 6));
                            if ($data === '[DONE]') {
                                $assistant->update([
                                    'content' => [['type'=>'text','value'=>$full]],
                                    'status'  => 'sent',
                                ]);
                                $send(['type'=>'done','message_id'=>$assistant->id]);
                                return;
                            }

                            $json = json_decode($data, true);
                            if (!$json) continue;

                            $delta = $json['choices'][0]['delta']['content'] ?? '';
                            if ($delta !== '') {
                                $full .= $delta;
                                $send(['type'=>'delta','data'=>$delta]);
                            }
                            \Log::info('SSE: history size', ['count'=>count($history)]);
                            \Log::info('SSE: first item', ['msg'=>$history[0] ?? null]);
                        }
                    }

                    $ping();
                }
            } catch (\Throwable $e) {
                $assistant->update([
                    'content'  => [['type'=>'text','value'=>$full]],
                    'status'   => 'sent',
                    'metadata' => array_merge($assistant->metadata ?? [], ['stream_error'=>$e->getMessage()]),
                ]);
                $send(['type'=>'error','message'=>$e->getMessage(), 'partial'=>mb_substr($full, -200)]);
                return;
            }

            // EOF without [DONE]
            $assistant->update([
                'content' => [['type'=>'text','value'=>$full]],
                'status'  => 'sent',
            ]);
            $send(['type'=>'done','message_id'=>$assistant->id]);
        }, 200, [
            'Content-Type'      => 'text/event-stream',
            'Cache-Control'     => 'no-cache, no-transform',
            'X-Accel-Buffering' => 'no',
            'Connection'        => 'keep-alive',
            'X-Stream-Route'    => 'GenerationController@stream',
        ]);

        return $response;
    }


    // ---------- small helpers ----------

    private function validateRequest(Request $req): array
    {
        return $req->validate( [
            'from_id'     => ['nullable','integer','exists:messages,id'],
            'prompt'      => ['nullable','string','max:20000'],
            'temperature' => ['nullable','numeric','min:0','max:2'],
        ]);
    }

    private function resolveFrom(Chat $chat, ?int $fromId): ?Message
    {
        if (!$fromId) return null;
        $from = Message::where('chat_id', $chat->id)->findOrFail($fromId);
        return $from;
    }

    private function partsToString($content): string
    {
        if (is_string($content)) return $content;
        if (is_array($content)) {
            return collect($content)->map(fn($p) => is_array($p) ? ($p['value'] ?? '') : (string)$p)->implode('');
        }
        return '';
    }

    private function pathToRoot(?Message $node)
    {
        $path = collect();
        while ($node) { $path->prepend($node); $node = $node->parent; }
        return $path;
    }
}
