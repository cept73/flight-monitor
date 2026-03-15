<?php

declare(strict_types=1);

namespace App\Services\Parsers;

use App\Contracts\ResponseParser;
use App\DTOs\FlightOfferDTO;
use App\Services\UrlGenerator;
use Carbon\Carbon;

/**
 * SRP: Только парсинг API ответа Pobeda
 * OCP: Можно заменить другим парсером без изменения PobedaParser
 */
class PobedaApiParser implements ResponseParser
{
    public function __construct(
        private readonly UrlGenerator $urlGenerator
    ) {
    }

    public function parse(array $data, array $context = []): array
    {
        $offers = $this->extractOffers($data);
        $result = [];

        foreach ($offers as $offer) {
            $dto = $this->parseOffer($offer, $context);
            if ($dto !== null) {
                $result[] = $dto;
            }
        }

        return $result;
    }

    public function supports(array $data): bool
    {
        return isset($data['data']['offers']) || isset($data['offers']);
    }

    private function extractOffers(array $data): array
    {
        return $data['data']['offers'] ?? $data['offers'] ?? [];
    }

    private function parseOffer(array $offer, array $context): ?FlightOfferDTO
    {
        $price = $this->extractPrice($offer);
        
        if ($price <= 0) {
            return null;
        }

        $departureDate = $this->extractDate($offer);
        $externalLink = $this->buildLink($context, $departureDate);

        return new FlightOfferDTO(
            price: $price,
            currency: $offer['price']['currency'] ?? 'RUB',
            airline: 'Pobeda',
            source: 'pobeda_api',
            departure: $departureDate,
            arrival: $this->extractArrival($offer),
            flightNumber: $offer['flightNumber'] ?? null,
            externalLink: $externalLink
        );
    }

    private function extractPrice(array $offer): float
    {
        $amount = $offer['price']['amount'] ?? $offer['price'] ?? 0;
        return (float) $amount;
    }

    private function extractDate(array $offer): ?Carbon
    {
        $date = $offer['departure']['date'] ?? $offer['departureDate'] ?? null;
        return $date ? Carbon::parse($date) : null;
    }

    private function extractArrival(array $offer): ?Carbon
    {
        $date = $offer['arrival']['date'] ?? null;
        return $date ? Carbon::parse($date) : null;
    }

    private function buildLink(array $context, ?Carbon $date): string
    {
        return $this->urlGenerator->generate(
            'pobeda',
            $context['origin'] ?? '',
            $context['destination'] ?? '',
            $date?->format('Y-m-d')
        );
    }
}
