<?php

namespace App\Console\Commands;

use App\Models\Price;
use App\Models\Route;
use App\Services\AmadeusService;
use App\Services\DealAnalyzer;
use App\Services\TelegramService;
use Illuminate\Console\Command;

class CheckFlights extends Command
{
    protected $signature = 'flights:check 
                            {--route= : Check specific route by ID}';
    
    protected $description = 'Check flight prices and post deals to Telegram';

    public function handle(
        AmadeusService $amadeus,
        DealAnalyzer $analyzer,
        TelegramService $telegram
    ): int {
        $query = Route::active();
        
        if ($this->option('route')) {
            $query->where('id', $this->option('route'));
        }
        
        $routes = $query->get();
        
        if ($routes->isEmpty()) {
            $this->warn('No active routes found');
            return 1;
        }

        $this->info("Checking {$routes->count()} routes...");

        foreach ($routes as $route) {
            $this->checkRoute($route, $amadeus, $analyzer, $telegram);
            sleep(1); // Rate limiting
        }

        $this->info('Done!');
        return 0;
    }

    private function checkRoute(
        Route $route,
        AmadeusService $amadeus,
        DealAnalyzer $analyzer,
        TelegramService $telegram
    ): void {
        $this->line("Checking: {$route->name}");

        $offers = $amadeus->searchFlights($route);
        
        if (empty($offers)) {
            $this->warn("No offers found for {$route->name}");
            return;
        }

        $cheapest = $amadeus->getCheapestOffer($offers);
        
        if (!$cheapest) {
            return;
        }

        $price = (float) $cheapest['price']['total'];
        $analysis = $analyzer->isGoodDeal($route, $price);

        // Save price to DB
        Price::create([
            'route_id' => $route->id,
            'price' => $price,
            'currency' => $cheapest['price']['currency'] ?? 'RUB',
            'airline' => $cheapest['validatingAirlineCodes'][0] ?? 'Unknown',
            'departure_date' => $cheapest['itineraries'][0]['segments'][0]['departure']['at'] ?? null,
            'is_deal' => $analysis['is_deal']
        ]);

        if ($analysis['is_deal']) {
            $this->info("🔥 Deal found: {$route->name} - {$price}₽");
            
            $telegram->postDeal([
                'route' => $route->name,
                'price' => $price,
                'currency' => $cheapest['price']['currency'] ?? 'RUB',
                'airline' => $cheapest['validatingAirlineCodes'][0] ?? 'Unknown',
                'departure' => $cheapest['itineraries'][0]['segments'][0]['departure']['at'] ?? null,
                'link' => $this->generateSearchLink($route),
                'reasons' => $analysis['reasons']
            ]);
        } else {
            $this->line("Price: {$price}₽ (not a deal)");
        }
    }

    private function generateSearchLink(Route $route): string
    {
        $dep = now()->addDays(7)->format('d.m.Y');
        $ret = now()->addDays(14)->format('d.m.Y');
        
        return "https://www.aviasales.ru/search/{$route->origin}{$dep}{$route->destination}{$ret}1";
    }
}
