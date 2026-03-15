<?php

namespace App\Services;

use Amadeus\Amadeus;
use App\Models\Route;

class AmadeusService
{
    private Amadeus $amadeus;
    
    public function __construct()
    {
        $this->amadeus = Amadeus::builder(
            config('services.amadeus.key'),
            config('services.amadeus.secret')
        )->build();
    }

    public function searchFlights(Route $route): array
    {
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
