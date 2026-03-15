<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\DealAnalysisDTO;
use App\DTOs\FlightOfferDTO;
use App\DTOs\PriceCalendarDTO;
use App\Models\Route;

/**
 * SRP: Координация уведомлений с графиками и роутингом
 */
class NotificationService
{
    public function __construct(
        private readonly TelegramService $telegram,
        private readonly ChannelRouterService $router,
        private readonly ChartGeneratorService $chartGenerator,
        private readonly PriceCalendarService $calendarService
    ) {
    }

    /**
     * Отправить уведомление о сделке с графиком цен
     *
     * @param array{
     *   outbound: PriceCalendarDTO,
     *   inbound: PriceCalendarDTO
     * } $calendars
     */
    public function notifyIfDeal(
        FlightOfferDTO $offer,
        Route $route,
        DealAnalysisDTO $analysis,
        array $calendars
    ): bool {
        if (!$analysis->isDeal) {
            return false;
        }

        $channelId = $this->router->resolveChannel($route);
        
        if (!$channelId) {
            Log::error('No channel resolved for route', ['route' => $route->name]);
            return false;
        }

        $reasons = array_merge(
            $analysis->reasons,
            ["источник: {$offer->source}"]
        );

        $dealData = [
            'route' => $route->name,
            'price' => $offer->price,
            'currency' => $offer->currency,
            'airline' => $offer->airline,
            'departure' => $offer->departure?->toDateTimeString(),
            'return_date' => $this->findBestReturnDate($calendars['inbound']),
            'link' => $offer->externalLink,
            'reasons' => $reasons,
            'chart_path' => null,
        ];

        // Генерируем график если есть данные
        if (!empty($calendars['outbound']->prices)) {
            try {
                $settings = $this->router->getSettings($route);
                
                if ($settings['show_chart']) {
                    $chartPath = $this->chartGenerator->generate(
                        $route,
                        $calendars,
                        $this->getHighlightDay($offer->departure, $calendars['outbound'])
                    );
                    $dealData['chart_path'] = $chartPath;
                }
            } catch (\Throwable $e) {
                Log::warning('Chart generation failed', ['error' => $e->getMessage()]);
                // Не прерываем отправку если график не сгенерировался
            }
        }

        return $this->telegram->postDeal($dealData, $channelId);
    }

    private function findBestReturnDate(PriceCalendarDTO $inbound): ?string
    {
        if ($inbound->bestDate) {
            return $inbound->bestDate;
        }

        // Берём первую доступную дату
        $dates = array_keys($inbound->prices);
        return $dates[0] ?? null;
    }

    private function getHighlightDay(?\DateTimeInterface $departure, PriceCalendarDTO $calendar): ?int
    {
        if (!$departure) {
            return null;
        }

        $departureStr = $departure->format('Y-m-d');
        $dates = array_keys($calendar->prices);
        
        // Находим индекс даты в массиве
        $index = array_search($departureStr, $dates);
        
        if ($index === false) {
            return null;
        }

        // Центрируем (средний элемент = 0)
        return $index - (int)(count($dates) / 2);
    }
}
