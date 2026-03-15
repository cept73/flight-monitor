<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\RetryableRequest;
use Illuminate\Support\Facades\Log;

/**
 * DRY: Вынес retry-логику в отдельный сервис
 * Можно использовать в любом HTTP клиенте
 */
class RetryService implements RetryableRequest
{
    private int $maxRetries;
    private int $retryDelayMs;

    public function __construct(int $maxRetries = 3, int $retryDelayMs = 1000)
    {
        $this->maxRetries = max(1, $maxRetries);
        $this->retryDelayMs = max(0, $retryDelayMs);
    }

    /**
     * Выполнить callback с retry логикой
     *
     * @template T
     * @param callable(): T $callback
     * @param string $context Контекст для логирования
     * @return T|null
     */
    public function executeWithRetry(callable $callback, string $context = ''): mixed
    {
        $attempt = 0;
        $lastException = null;

        while ($attempt < $this->maxRetries) {
            try {
                $result = $callback();
                
                if ($result !== null) {
                    return $result;
                }

                Log::warning("Retryable request returned null", [
                    'context' => $context,
                    'attempt' => $attempt + 1
                ]);

            } catch (\Throwable $e) {
                $lastException = $e;
                Log::warning("Retryable request failed", [
                    'context' => $context,
                    'attempt' => $attempt + 1,
                    'error' => $e->getMessage()
                ]);
            }

            $attempt++;
            
            if ($attempt < $this->maxRetries) {
                usleep($this->retryDelayMs * 1000);
            }
        }

        Log::error("All retry attempts failed", [
            'context' => $context,
            'attempts' => $this->maxRetries,
            'last_error' => $lastException?->getMessage()
        ]);

        return null;
    }

    public function getMaxRetries(): int
    {
        return $this->maxRetries;
    }

    public function getRetryDelay(): int
    {
        return $this->retryDelayMs * 1000; // в микросекундах
    }
}
