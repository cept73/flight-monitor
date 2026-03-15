<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTOs\FlightOfferDTO;

/**
 * Интерфейс для парсеров ответов
 * OCP: Разные стратегии парсинга независимы
 */
interface ResponseParser
{
    /**
     * @return array<FlightOfferDTO>
     */
    public function parse(array $data, array $context = []): array;

    /**
     * Поддерживает ли этот парсер данные
     */
    public function supports(array $data): bool;
}
