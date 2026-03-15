<?php

declare(strict_types=1);

namespace App\Services\Parsers;

use App\DTOs\FlightOfferDTO;
use App\Services\UrlGenerator;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * SRP: Только HTML парсинг (fallback)
 */
class PobedaHtmlParser
{
    public function __construct(
        private readonly UrlGenerator $urlGenerator
    ) {
    }

    /**
     * @return array<FlightOfferDTO>
     */
    public function parse(string $html, string $url, string $date): array
    {
        // Пробуем JSON в HTML первым делом
        $offers = $this->parseJsonState($html, $url, $date);
        
        if (!empty($offers)) {
            return $offers;
        }

        // Fallback: regex по data-атрибутам
        return $this->parseDataAttributes($html, $url, $date);
    }

    /**
     * @return array<FlightOfferDTO>
     */
    private function parseJsonState(string $html, string $url, string $date): array
    {
        if (!preg_match('/window\.__INITIAL_STATE__\s*=\s*({.+?});/s', $html, $matches)) {
            return [];
        }

        try {
            $data = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
            $offers = $data['flights'] ?? $data['offers'] ?? [];
            
            return array_map(
                fn ($offer) => $this->createDtoFromArray($offer, $url, $date),
                array_filter($offers, fn ($o) => !empty($o['price']))
            );

        } catch (\JsonException $e) {
            Log::warning('Failed to parse Pobeda JSON state', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * @return array<FlightOfferDTO>
     */
    private function parseDataAttributes(string $html, string $url, string $date): array
    {
        if (!preg_match_all('/data-price="(\d+)"/', $html, $matches)) {
            return [];
        }

        return array_map(
            fn ($price) => new FlightOfferDTO(
                price: (float) $price,
                currency: 'RUB',
                airline: 'Pobeda',
                source: 'pobeda_html_regex',
                departure: Carbon::parse($date),
                externalLink: $url
            ),
            $matches[1]
        );
    }

    private function createDtoFromArray(array $offer, string $url, string $date): FlightOfferDTO
    {
        return new FlightOfferDTO(
            price: (float) ($offer['price'] ?? 0),
            currency: 'RUB',
            airline: 'Pobeda',
            source: 'pobeda_html_json',
            departure: isset($offer['departure']) 
                ? Carbon::parse($offer['departure']) 
                : Carbon::parse($date),
            externalLink: $url
        );
    }
}
