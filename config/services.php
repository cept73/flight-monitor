<?php

declare(strict_types=1);

return [
    'amadeus' => [
        'key' => env('AMADEUS_KEY'),
        'secret' => env('AMADEUS_SECRET'),
    ],
    
    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'channel_id' => env('TELEGRAM_CHANNEL_ID'),
    ],
    
    'price' => [
        'threshold' => (float) env('PRICE_THRESHOLD', 15000),
    ],
    
    'http' => [
        'user_agent' => env(
            'HTTP_USER_AGENT',
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
        ),
        'timeout' => (int) env('HTTP_TIMEOUT', 30),
        'retry_attempts' => (int) env('HTTP_RETRY_ATTEMPTS', 3),
        'retry_delay_ms' => (int) env('HTTP_RETRY_DELAY_MS', 1000),
    ],
];
