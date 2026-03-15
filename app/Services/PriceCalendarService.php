<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\FlightOfferDTO;
use App\DTOs\PriceCalendarDTO;
use App\Models\Route;
use Carbon\Carbon;

/**
 * Сервис для сбора цен на диапазон дат (±N дней)
 * Для построения графиков и сравнений
 */
class PriceCalendarService
{
    public function __construct(
        private readonly AmadeusService $amadeus,
        private readonly ParserManager $parserManager,
        private readonly FlightCollectorService $collector
    ) {
    }

    /**
     * Собрать цены для маршрута на диапазон дат
     *
     * @return array<string, PriceCalendarDTO> [direction => calendar]
     */
    public function collectCalendar(
        Route $route,
        Carbon $baseDate,
        int $daysWindow = 3
    ): array {
        $departureCalendar = $this->collectForLeg(
            origin: $route->origin,
            destination: $route->destination,
            baseDate: $baseDate,
            daysWindow: $daysWindow
        );

        $returnDate = $baseDate->copy()->addDays(7);
        $returnCalendar = $this->collectForLeg(
            origin: $route->destination,
            destination: $route->origin,
            baseDate: $returnDate,
            daysWindow: $daysWindow
        );

        return [
            'outbound' => $departureCalendar,
            'inbound' => $returnCalendar,
        ];
    }

    /**
     * Собрать цены для одного направления
     */
    private function collectForLeg(
        string $origin,
        string $destination,
        Carbon $baseDate,
        int $daysWindow
    ): PriceCalendarDTO {
        $prices = [];
        $bestPrice = null;
        $bestDate = null;
        $bestDays = [];

        // Проверяем ±N дней
        for ($i = -$daysWindow; $i <= $daysWindow; $i++) {
            $date = $baseDate->copy()->addDays($i);
            $dateStr = $date->format('Y-m-d');

            $bestPriceForDay = $this->getBestPriceForDay($origin, $destination, $date);

            if ($bestPriceForDay !== null) {
                $prices[$dateStr] = $bestPriceForDay;

                if ($bestPrice === null || $bestPriceForDay < $bestPrice) {
                    $bestPrice = $bestPriceForDay;
                    $bestDate = $dateStr;
                }

                // Выделяем дни с ценой отличающейся не более чем на 10% от лучшей
                if ($bestPriceForDay <= $bestPrice * 1.1) {
                    $bestDays[] = $dateStr;
                }
            }

            // Небольшая задержка между запросами
            usleep(200_000); // 200ms
        }

        return new PriceCalendarDTO(
            prices: $prices,
            bestPrice: $bestPrice,
            bestDate: $bestDate,
            bestDays: $bestDays
        );
    }

    /**
     * Лучшая цена за конкретный день (из всех источников)
     */
    private function getBestPriceForDay(string $origin, string $destination, Carbon $date): ?float
    {
        // Создаём временный объект Route для совместимости
        $tempRoute = new Route([
            'origin' => $origin,
            'destination' => $destination,
        ]);

        $offers = [];

        // Пробуем Amadeus
        if ($this->amadeus->isEnabled()) {
            try {
                $amadeusData = $this->amadeus->searchFlights($tempRoute);
                $amadeusOffers = $this->collector->convertAmadeusResponse($amadeusData, $tempRoute);
                $offers = array_merge($offers, $amadeusOffers);
            } catch (\Throwable $e) {
                // Логируем но не прерываем
            }
        }

        // Пробуем парсеры (не все поддерживают поиск по конкретной дате)
        try {
            $parserOffers = $this->parserManager->searchAll(
                $tempRoute,
                $date->format('Y-m-d')
            );
            $offers = array_merge($offers, $parserOffers);
        } catch (\Throwable $e) {
            // Логируем но не прерываем
        }

        if (empty($offers)) {
            return null;
        }

        $cheapest = $this->collector->cheapest($offers);

        return $cheapest?->price;
    }

    /**
     * Найти лучшие комбинации туда-обратно
     *
     * @return array<array{outbound: string, inbound: string, total: float}>
     */
    public function findBestCombinations(
        PriceCalendarDTO $outbound,
        PriceCalendarDTO $inbound,
        int $maxResults = 5
    ): array {
        $combinations = [];

        foreach ($outbound->prices as $outDate => $outPrice) {
            foreach ($inbound->prices as $inDate => $inPrice) {
                // Проверяем что обратный не раньше прямого
                if ($inDate <= $outDate) {
                    continue;
                }

                $combinations[] = [
                    'outbound' => $outDate,
                    'inbound' => $inDate,
                    'total' => $outPrice + $inPrice,
                ];
            }
        }

        usort($combinations, fn ($a, $b) => $a['total'] <=> $b['total']);

        return array_slice($combinations, 0, $maxResults);
    }
}
