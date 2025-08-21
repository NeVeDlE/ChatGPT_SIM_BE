<?php

namespace App\Services\Chat\LLM;

use http\Exception\RuntimeException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Psr\Http\Message\StreamInterface;

class GroqClient
{
    public function streamChat(array $messages, array $options = []): StreamInterface
    {
        $cfg = config('llm.groq');

        if (empty($cfg['api_key'])) {
            throw new \RuntimeException('GROQ_API_KEY is missing.');
        }

        $payload = array_merge([
            'model'       => $cfg['model'],
            'messages'    => $messages,
            'stream'      => true,
            'temperature' => $options['temperature'] ?? 0.7,
        ], $options['extra'] ?? []);

        $timeout = array_key_exists('timeout', $cfg) ? (int)$cfg['timeout'] : 0;
        \Log::info('Groq POST', ['model'=>$payload['model'], 'messages_count'=>count($payload['messages'])]);

        $response = Http::withToken($cfg['api_key'])
            ->asJson()
            ->withHeaders([
                'Accept'        => 'text/event-stream',
                'Cache-Control' => 'no-cache',
                'Connection'    => 'keep-alive',
                'User-Agent'    => 'ChatSim-Laravel/1.0',
            ])
            ->timeout($timeout)     // 0 = no total timeout (best for SSE)
            ->connectTimeout(15)
            ->withOptions(['stream' => true])
            ->post("{$cfg['base']}/chat/completions", $payload);

        if ($response->failed()) {
            $psr = $response->toPsrResponse();
            $err = (string)$psr->getBody();
            Log::warning('Groq streamChat failed', ['status'=>$response->status(), 'body'=>mb_substr($err,0,2000)]);
            throw new \RuntimeException("Groq error {$response->status()}: " . $err);
        }

        $ct = strtolower($response->header('Content-Type') ?? '');
        if (strpos($ct, 'text/event-stream') === false) {
            $preview = mb_substr((string)$response->toPsrResponse()->getBody(), 0, 500);
            throw new \RuntimeException("Groq returned non-SSE response (Content-Type: {$ct}). Body preview: {$preview}");
        }

        return $response->toPsrResponse()->getBody();
    }
}
