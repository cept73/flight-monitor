<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * SRP: Только HTTP запросы
 * DRY: Retry логика вынесена в RetryService
 */
class HttpClientService
{
    private RetryService $retryService;

    public function __construct(?RetryService $retryService = null)
    {
        $this->retryService = $retryService ?? new RetryService();
    }

    public function get(string $url, array $headers = [], array $query = []): ?array
    {
        return $this->retryService->executeWithRetry(
            callback: function () use ($url, $headers, $query) {
                $response = Http::withHeaders($headers)
                    ->timeout(30)
                    ->get($url, $query);

                return $response->successful() 
                    ? ($response->json() ?? ['html' => $response->body()])
                    : null;
            },
            context: "GET {$url}"
        );
    }

    public function post(string $url, array $data = [], array $headers = []): ?array
    {
        return $this->retryService->executeWithRetry(
            callback: function () use ($url, $data, $headers) {
                $response = Http::withHeaders($headers)
                    ->timeout(30)
                    ->post($url, $data);

                return $response->successful() 
                    ? ($response->json() ?? ['html' => $response->body()])
                    : null;
            },
            context: "POST {$url}"
        );
    }

    public function getHtml(string $url, array $headers = []): ?string
    {
        $defaultHeaders = [
            'User-Agent' => config(
                'services.http.user_agent',
                'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
            ),
            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            'Accept-Language' => 'ru-RU,ru;q=0.9,en-US;q=0.8,en;q=0.7',
        ];

        return $this->retryService->executeWithRetry(
            callback: function () use ($url, $headers, $defaultHeaders) {
                $response = Http::withHeaders(array_merge($defaultHeaders, $headers))
                    ->timeout(30)
                    ->get($url);

                return $response->successful() ? $response->body() : null;
            },
            context: "HTML {$url}"
        );
    }
}
