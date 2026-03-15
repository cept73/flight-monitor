<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\DealAnalysisDTO;
use App\DTOs\FlightOfferDTO;
use App\Models\Price;
use App\Models\Route;

class DealAnalyzer
{
    private float $threshold;

    public function __construct(?float $threshold = null)
    {
        $this->threshold = $threshold ?? (float) config('services.price.threshold', 15000);
    }

    public function analyze(FlightOfferDTO $offer, Route $route): DealAnalysisDTO
    {
        $stats = $this->getPriceStats($route);

        $isBelowThreshold = $offer->price < $this->threshold;
        $isThirtyPercentBelow = $stats['avg'] > 0 && $offer->price < ($stats['avg'] * 0.7);
        $isNewMinimum = $stats['min'] < PHP_INT_MAX && $offer->price < $stats['min'];

        $isDeal = $isBelowThreshold || $isThirtyPercentBelow || $isNewMinimum;

        $reasons = array_filter([
            $isThirtyPercentBelow ? '30% ниже средней' : null,
            $isNewMinimum ? 'новый минимум' : null,
            $isBelowThreshold ? "ниже порога ({$this->threshold})" : null,
        ]);

        return new DealAnalysisDTO(
            isDeal: $isDeal,
            reasons: $reasons,
            stats: $stats
        );
    }

    /**
     * @return array{avg: float, min: float, count: int}
     */
    private function getPriceStats(Route $route): array
    {
        $prices = Price::where('route_id', $route->id)
            ->recent(30)
            ->pluck('price');

        if ($prices->isEmpty()) {
            return [
                'avg' => 0.0,
                'min' => PHP_INT_MAX,
                'count' => 0
            ];
        }

        return [
            'avg' => (float) $prices->avg(),
            'min' => (float) $prices->min(),
            'count' => $prices->count()
        ];
    }
}
