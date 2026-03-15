<?php

namespace App\Contracts;

/**
 * Интерфейс для retry-логики
 * Для следования DRY принципу
 */
interface RetryableRequest
{
    /**
     * Выполнить с retry
     *
     * @template T
     * @param callable(): T $callback
     * @return T|null
     */
    public function executeWithRetry(callable $callback): mixed;

    /**
     * Задержка между попытками (в микросекундах)
     */
    public function getRetryDelay(): int;

    /**
     * Максимальное количество попыток
     */
    public function getMaxRetries(): int;
}
