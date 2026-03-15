<?php

declare(strict_types=1);

namespace App\DTOs;

use Carbon\Carbon;

/**
 * Data Transfer Object для предложения рейса
 * Immutable - все свойства readonly
 */
readonly class FlightOfferDTO
{
    public function __construct(
        public float $price,
        public string $currency,
        public string $airline,
        public string $source,
        public ?Carbon $departure = null,
        public ?Carbon $arrival = null,
        public ?string $flightNumber = null,
        public ?string $externalLink = null,
        public array $metadata = []
    ) {
    }

    /**
     * Создание из массива (для совместимости с legacy)
     */
    public static function fromArray(array $data): self
    {
        $departure = isset($data['departure']) 
            ? Carbon::parse($data['departure']) 
            : null;
            
        $arrival = isset($data['arrival']) 
            ? Carbon::parse($data['arrival']) 
            : null;

        return new self(
            price: (float) ($data['price'] ?? 0),
            currency: $data['currency'] ?? 'RUB',
            airline: $data['airline'] ?? 'Unknown',
            source: $data['source'] ?? $data['parser'] ?? 'unknown',
            departure: $departure,
            arrival: $arrival,
            flightNumber: $data['flight_number'] ?? null,
            externalLink: $data['external_link'] ?? $data['link'] ?? null,
            metadata: $data['metadata'] ?? []
        );
    }

    /**
     * Конвертация в массив для сохранения в БД
     */
    public function toArray(): array
    {
        return [
            'price' => $this->price,
            'currency' => $this->currency,
            'airline' => $this->airline,
            'source' => $this->source,
            'external_link' => $this->externalLink,
            'departure_date' => $this->departure,
        ];
    }

    /**
     * Форматированная цена для отображения
     */
    public function formattedPrice(): string
    {
        return number_format($this->price, 0, '', ' ');
    }
}
