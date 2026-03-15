<?php

declare(strict_types=1);

namespace App\DTOs;

use Carbon\Carbon;

/**
 * DTO для календаря цен (цены на ±N дней)
 *
 * @implements \ArrayAccess<string, float>
 */
readonly class PriceCalendarDTO implements \ArrayAccess
{
    /**
     * @param array<string, float> $prices ["2024-02-01" => 15000, ...]
     * @param array<string> $bestDays
     */
    public function __construct(
        public array $prices,
        public ?float $bestPrice = null,
        public ?string $bestDate = null,
        public array $bestDays = []
    ) {
    }

    public static function empty(): self
    {
        return new self(prices: []);
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->prices[$offset]);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->prices[$offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        // Immutable - не поддерживается
    }

    public function offsetUnset(mixed $offset): void
    {
        // Immutable - не поддерживается
    }

    /**
     * Получить цену для конкретной даты
     */
    public function getPrice(string $date): ?float
    {
        return $this->prices[$date] ?? null;
    }

    /**
     * Средняя цена за период
     */
    public function average(): ?float
    {
        if (empty($this->prices)) {
            return null;
        }

        return array_sum($this->prices) / count($this->prices);
    }

    /**
     * Диапазон цен
     *
     * @return array{min: ?float, max: ?float}
     */
    public function range(): array
    {
        if (empty($this->prices)) {
            return ['min' => null, 'max' => null];
        }

        return [
            'min' => min($this->prices),
            'max' => max($this->prices),
        ];
    }
}
