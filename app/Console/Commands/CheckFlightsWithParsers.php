<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Route;
use App\Services\AmadeusService;
use App\Services\BatchDigestService;
use App\Services\ChannelRouterService;
use App\Services\DealAnalyzer;
use App\Services\FlightCollectorService;
use App\Services\NotificationService;
use App\Services\ParserManager;
use App\Services\PriceCalendarService;
use App\Services\PriceStorageService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class CheckFlightsWithParsers extends Command
{
    protected $signature = 'flights:check-all 
                            {--route= : Check specific route by ID}
                            {--group= : Check specific monitor group by ID}
                            {--country-from= : Filter by origin country (RU, TR, etc)}
                            {--country-to= : Filter by destination country}
                            {--source= : только один источник: amadeus, parsers, all}
                            {--mode=immediate : Режим отправки: immediate|batch}
                            {--send-digest : Отправить накопленные дайджесты}';
    
    protected $description = 'Check flight prices and send deals (immediate or batch mode)';

    public function __construct(
        private readonly AmadeusService $amadeus,
        private readonly ParserManager $parserManager,
        private readonly FlightCollectorService $collector,
        private readonly PriceCalendarService $calendarService,
        private readonly DealAnalyzer $analyzer,
        private readonly PriceStorageService $storage,
        private readonly NotificationService $notifier,
        private readonly ChannelRouterService $router,
        private readonly BatchDigestService $batchService
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        // Режим отправки дайджестов
        if ($this->option('send-digest')) {
            return $this->sendDigests();
        }

        $routes = $this->getRoutes();
        
        if ($routes->isEmpty()) {
            $this->warn('No routes found for the given criteria');
            return 1;
        }

        $source = $this->option('source') ?? 'all';
        $mode = $this->option('mode') ?? 'immediate';

        // Показываем статус Amadeus
        if (!$this->amadeus->isEnabled()) {
            $this->warn('Amadeus API is disabled (no credentials configured)');
        }

        $this->info("Checking {$routes->count()} routes (source: {$source}, mode: {$mode})...");

        foreach ($routes as $route) {
            $this->processRoute($route, $source, $mode);
        }

        // Если batch-режим — отправляем дайджесты
        if ($mode === 'batch') {
            $this->info('\nSending batched digests...');
            $results = $this->batchService->sendAllDigests();
            
            foreach ($results as $channel => $success) {
                $icon = $success ? '✓' : '✗';
                $this->line("  {$icon} {$channel}");
            }
        }

        $this->info('Done!');
        return 0;
    }

    private function sendDigests(): int
    {
        $this->info('Sending all pending digests...');
        
        $results = $this->batchService->sendAllDigests();
        
        if (empty($results)) {
            $this->warn('No pending deals found');
            return 0;
        }

        foreach ($results as $channel => $success) {
            $icon = $success ? '✓' : '✗';
            $this->line("{$icon} {$channel}");
        }

        $successCount = count(array_filter($results));
        $this->info("Sent {$successCount}/" . count($results) . ' digests');

        return 0;
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, Route>
     */
    private function getRoutes()
    {
        $query = Route::with('monitorGroup')->active();

        if ($this->option('route')) {
            $query->where('id', $this->option('route'));
            return $query->get();
        }

        if ($this->option('group')) {
            $query->where('monitor_group_id', $this->option('group'));
            return $query->get();
        }

        if ($this->option('country-from') || $this->option('country-to')) {
            $from = $this->option('country-from');
            $to = $this->option('country-to');

            $query->whereHas('monitorGroup', function ($q) use ($from, $to) {
                if ($from) {
                    $q->where('country_from', strtoupper($from));
                }
                if ($to) {
                    $q->where('country_to', strtoupper($to));
                }
            });
        }

        return $query->get();
    }

    private function processRoute(Route $route, string $source, string $mode): void
    {
        $this->line("\n📍 " . str_repeat('─', 50));
        $this->line("Route: {$route->name}");
        
        $groupName = $route->monitorGroup?->name ?? 'default';
        $channel = $route->monitorGroup?->telegram_channel_id ?? 'default';
        $this->line("Group: {$groupName} → {$channel}");

        $settings = $this->router->getSettings($route);
        $daysWindow = $settings['days_window'];

        $baseDate = now()->addDays(7);
        
        $this->info("  Collecting prices for ±{$daysWindow} days...");
        
        $calendars = $this->calendarService->collectCalendar(
            $route,
            $baseDate,
            $daysWindow
        );

        $this->displayCalendarSummary($calendars);

        $centralDate = $baseDate->format('Y-m-d');
        $bestOutbound = $calendars['outbound'][$centralDate] ?? null;
        
        if ($bestOutbound === null) {
            $this->warn("  No price data for target date");
            return;
        }

        $combinations = $this->calendarService->findBestCombinations(
            $calendars['outbound'],
            $calendars['inbound'],
            3
        );

        if (empty($combinations)) {
            $this->warn("  No valid combinations found");
            return;
        }

        $bestCombination = $combinations[0];
        $totalPrice = $bestCombination['total'];

        $this->line("  Best total: " . number_format($totalPrice) . " ₽");

        $offer = $this->createOfferFromCombination($route, $bestCombination, $calendars);
        $analysis = $this->analyzer->analyze($offer, $route);

        $this->storage->store($offer, $route, $analysis);

        if (!$analysis->isDeal) {
            $this->line("  Not a deal (reasons: " . implode(', ', $analysis->reasons) . ")");
            return;
        }

        $this->info("  🔥 DEAL FOUND!");

        // Режим отправки
        if ($mode === 'batch') {
            $this->batchService->queueDeal($offer, $route, $analysis, $calendars);
            $this->line("  Queued for batch digest");
        } else {
            $this->notifier->notifyIfDeal($offer, $route, $analysis, $calendars);
            $this->line("  Sent immediately");
        }
    }

    /**
     * @param array{outbound: \App\DTOs\PriceCalendarDTO, inbound: \App\DTOs\PriceCalendarDTO} $calendars
     */
    private function displayCalendarSummary(array $calendars): void
    {
        foreach (['outbound' => 'Туда', 'inbound' => 'Обратно'] as $key => $label) {
            $calendar = $calendars[$key];
            $prices = $calendar->prices;
            
            if (empty($prices)) {
                $this->warn("  {$label}: нет данных");
                continue;
            }

            $range = $calendar->range();
            $line = sprintf(
                "  %s: %d цен, диапазон %.0f-%.0f",
                $label,
                count($prices),
                $range['min'],
                $range['max']
            );
            
            $this->line($line);
        }
    }

    /**
     * @param array{outbound: string, inbound: string, total: float} $combination
     * @param array{outbound: \App\DTOs\PriceCalendarDTO, inbound: \App\DTOs\PriceCalendarDTO} $calendars
     */
    private function createOfferFromCombination(
        Route $route,
        array $combination,
        array $calendars
    ): \App\DTOs\FlightOfferDTO {
        return new \App\DTOs\FlightOfferDTO(
            price: $combination['total'],
            currency: 'RUB',
            airline: 'Multiple',
            source: 'calendar_combined',
            departure: Carbon::parse($combination['outbound']),
            externalLink: $this->generateAviasalesLink(
                $route,
                $combination['outbound'],
                $combination['inbound']
            ),
            metadata: [
                'outbound_price' => $calendars['outbound'][$combination['outbound']] ?? 0,
                'inbound_price' => $calendars['inbound'][$combination['inbound']] ?? 0,
            ]
        );
    }

    private function generateAviasalesLink(Route $route, string $outDate, string $inDate): string
    {
        $outFormatted = Carbon::parse($outDate)->format('d.m.Y');
        $inFormatted = Carbon::parse($inDate)->format('d.m.Y');
        
        return sprintf(
            'https://www.aviasales.ru/search/%s%s%s%s1',
            $route->origin,
            $outFormatted,
            $route->destination,
            $inFormatted
        );
    }
}
