<?php

return [
    /*
    |--------------------------------------------------------------------------
    | AI Tutor
    |--------------------------------------------------------------------------
    |
    | Konfigurasi ini sengaja terpisah dari kode controller agar API key tidak
    | pernah perlu masuk ke aplikasi mobile atau repository.
    |
    */

    'provider' => env('AI_PROVIDER', 'groq'),

    'groq' => [
        'key' => env('GROQ_API_KEY'),
        'model' => env('GROQ_MODEL', 'openai/gpt-oss-20b'),
        'base_url' => env('GROQ_BASE_URL', 'https://api.groq.com/openai/v1'),
    ],

    // Pembatasan ini menjaga demo Free Plan agar satu pengguna tidak
    // menghabiskan quota semua peserta.
    'max_output_tokens' => (int) env('AI_MAX_OUTPUT_TOKENS', 300),
    'temperature' => (float) env('AI_TEMPERATURE', 0.2),
    'timeout_seconds' => (int) env('AI_TIMEOUT_SECONDS', 15),
    'daily_message_limit' => (int) env('AI_DAILY_MESSAGE_LIMIT', 20),
    'global_daily_message_limit' => (int) env('AI_GLOBAL_DAILY_LIMIT', 500),
    'history_limit' => (int) env('AI_HISTORY_LIMIT', 4),
];
