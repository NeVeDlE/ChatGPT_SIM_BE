<?php
return [
    'groq' => [
        'api_key' => env('GROQ_API_KEY'),
        'base'    => env('GROQ_BASE', 'https://api.groq.com/openai/v1'),
        'model'   => env('GROQ_MODEL', 'llama-3.1-8b-instant'),
        'timeout' => env('GROQ_TIMEOUT', 0), // 0 = no timeout (best for SSE)
    ],
];

