<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\DealAnalysisDTO;
use App\DTOs\FlightOfferDTO;
use App\Models\Price;
use App\Models\Route;

/**
 * SRP: Только сохранение цен в БД
 */
class PriceStorageService
{
    public function store(
        FlightOfferDTO $offer,
        Route $route,
        DealAnalysisDTO $analysis
    ): Price {
        return Price::create([
            'route_id' => $route->id,
            ...$offer->toArray(),
            'is_deal' => $analysis->isDeal
        ]);
    }
}
