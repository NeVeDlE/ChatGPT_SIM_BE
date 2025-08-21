<?php

namespace App\Traits;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;

use Symfony\Component\HttpClient\EventSourceHttpClient;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\HttpFoundation\StreamedResponse;

trait HandlesStreamingResponses
{
    /**
     * Handle SSE (Server-Sent Events) Streaming Response with dynamic parameters.
     *
     * @param string $endpoint The API endpoint (e.g., model name).
     * @param array|null $params Optional query parameters (default: from request).
     * @param array $headers Optional headers.
     * @param string $logChannel
     * @param string|null $url
     * @param string $method
     * @return StreamedResponse
     */
    public function streamResponse(
        string $endpoint,
        ?array $params = null,
        array  $headers = [],
        string $logChannel = 'chat',
        string $url = null,
        string $method = 'GET'
    ): StreamedResponse
    {
        $client = HttpClient::create(['timeout' => 300]);
        $eventClient = new EventSourceHttpClient($client, 10);

        // Fetch params dynamically if not provided
        $params = $params ?? request()->all();

        Log::channel($logChannel ?? 'chat')->info('Streaming request params: ' . json_encode($params));

        $url = ($url ?? config('ai-server.url.prod')) . "/{$endpoint}";

        return Response::stream(function () use ($eventClient, $url, $params, $method) {
            try {
                if (strtoupper($method) === 'GET') {
                    $url .= '?' . http_build_query($params);
                    $source = $eventClient->connect($url);
                } else { // POST method
                    $source = $eventClient->connect($url, [
                        'headers' => ['Content-Type' => 'application/json'],
                        'body' => json_encode($params),
                    ], $method);
                }

                while ($source) {
                    foreach ($eventClient->stream($source, 300) as $chunk) {
                        if ($chunk instanceof ServerSentEvent) {
                            $data = $chunk->getData();
                            echo "data: {$data}\n\n";
                            ob_flush();
                            flush();
                        }
                        if ($chunk->isTimeout()) {
                            echo "data: {\"type\":\"finished\",\"data\":\"Timeout\"}\n\n";
                            ob_flush();
                            flush();
                            continue;
                        }
                        if ($chunk->isFirst()) {
                            continue;
                        }

                        if ($chunk->isLast()) {
                            return;
                        }
                    }
                }
            } catch (\Exception $exception) {
                Log::channel($logChannel ?? 'chat')->error('Error streaming response: ' . $exception->getMessage());
                $message = json_encode([
                    "type" => "error",
                    "data" => "⚠️ **Warning** : Something went wrong. Please try again."
                ]);
                echo "data: {$message}\n\n";
            }
        }, 200, array_merge([
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
        ], $headers));
    }
}
