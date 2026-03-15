<?php

namespace App\Services;

use Amadeus\Amadeus;
use App\Models\Route;

class AmadeusService
{
    private ?Amadeus $amadeus = null;
    private readonly bool $isEnabled;

    public function __construct()
    {
        $key = config('services.amadeus.key');
        $secret = config('services.amadeus.secret');

        $this->isEnabled = !empty($key) && !empty($secret);

        if ($this->isEnabled) {
            try {
                $this->amadeus = Amadeus::builder($key, $secret)->build();
            } catch (\Throwable $e) {
                \Log::warning('Amadeus initialization failed: ' . $e->getMessage());
                $this->isEnabled = false;
            }
        } else {
            \Log::info('Amadeus API is disabled (no credentials configured). Using parsers only.');
        }
    }

    /**
     * Проверить, доступен ли Amadeus API
     */
    public function isEnabled(): bool
    {
        return $this->isEnabled && $this->amadeus !== null;
    }

    public function searchFlights(Route $route): array
    {
        if (!$this->isEnabled()) {
            return [];
        }

        $departureDate = now()->addDays(7)->format('Y-m-d');
        $returnDate = now()->addDays(14)->format('Y-m-d');

        try {
            $response = $this->amadeus->getShopping()->getFlightOffers()->get([
                'originLocationCode' => $route->origin,
                'destinationLocationCode' => $route->destination,
                'departureDate' => $departureDate,
                'returnDate' => $returnDate,
                'adults' => 1,
                'max' => 5,
                'currencyCode' => 'RUB'
            ]);

            if ($response->getStatusCode() !== 200) {
                return [];
            }

            $data = json_decode($response->getBody(), true);
            return $data['data'] ?? [];

        } catch (\Exception $e) {
            \Log::error("Amadeus API error for {$route->name}: " . $e->getMessage());
            return [];
        }
    }

    public function getCheapestOffer(array $offers): ?array
    {
        if (empty($offers)) {
            return null;
        }

        usort($offers, function ($a, $b) {
            return (float)($a['price']['total'] ?? PHP_INT_MAX)
                <=> (float)($b['price']['total'] ?? PHP_INT_MAX);
        });

        return $offers[0];
    }
}
