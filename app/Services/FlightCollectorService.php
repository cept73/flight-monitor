<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\FlightOfferDTO;
use App\Models\Route;

/**
 * SRP: Сбор и валидация предложений из разных источников
 */
class FlightCollectorService
{
    public function __construct(
        private readonly UrlGenerator $urlGenerator
    ) {
    }

    /**
     * @param array<FlightOfferDTO> $offers
     * @return array<FlightOfferDTO>
     */
    public function collect(array $offers): array
    {
        $valid = array_filter($offers, [$this, 'isValid']);
        
        usort($valid, fn (FlightOfferDTO $a, FlightOfferDTO $b) => 
            $a->price <=> $b->price
        );

        return $valid;
    }

    public function isValid(?FlightOfferDTO $offer): bool
    {
        if ($offer === null) {
            return false;
        }

        return $offer->price > 0 && $offer->price < 1_000_000;
    }

    /**
     * @return array<FlightOfferDTO>
     */
    public function convertAmadeusResponse(array $amadeusData, Route $route): array
    {
        $result = [];

        foreach ($amadeusData as $offer) {
            $dto = $this->convertSingleAmadeusOffer($offer, $route);
            if ($dto !== null) {
                $result[] = $dto;
            }
        }

        return $result;
    }

    private function convertSingleAmadeusOffer(array $offer, Route $route): ?FlightOfferDTO
    {
        $price = (float) ($offer['price']['total'] ?? 0);
        
        if ($price <= 0) {
            return null;
        }

        $departure = $offer['itineraries'][0]['segments'][0]['departure']['at'] ?? null;

        return new FlightOfferDTO(
            price: $price,
            currency: $offer['price']['currency'] ?? 'RUB',
            airline: $offer['validatingAirlineCodes'][0] ?? 'Unknown',
            source: 'amadeus',
            departure: $departure ? \Carbon\Carbon::parse($departure) : null,
            externalLink: $this->generateAmadeusLink($route)
        );
    }

    private function generateAmadeusLink(Route $route): string
    {
        $dep = $this->urlGenerator->aviasalesFormat(now()->addDays(7));
        $ret = $this->urlGenerator->aviasalesFormat(now()->addDays(14));
        
        return "https://www.aviasales.ru/search/{$route->origin}{$dep}{$route->destination}{$ret}1";
    }

    /**
     * Самое дешёвое предложение
     */
    public function cheapest(array $offers): ?FlightOfferDTO
    {
        if (empty($offers)) {
            return null;
        }

        $sorted = $this->collect($offers);
        return $sorted[0] ?? null;
    }
}
