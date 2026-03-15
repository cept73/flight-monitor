<?php

namespace App\Console\Commands;

use App\Models\Route;
use App\Services\ParserManager;
use Illuminate\Console\Command;

class TestParser extends Command
{
    protected $signature = 'parser:test 
                            {parser? : Название парсера (pobeda, turkish, all)}
                            {--route=1 : ID маршрута}';
    
    protected $description = 'Тестирование парсеров';

    public function handle(ParserManager $manager): int
    {
        $parserName = $this->argument('parser') ?? 'all';
        $routeId = $this->option('route');
        
        $route = Route::find($routeId);
        if (!$route) {
            $this->error("Route #{$routeId} not found");
            return 1;
        }

        $this->info("Testing route: {$route->name}");
        $this->info("Date: " . now()->addDays(7)->format('Y-m-d'));

        if ($parserName === 'all') {
            $results = $manager->searchAll($route, now()->addDays(7)->format('Y-m-d'));
            
            $this->table(
                ['Price', 'Currency', 'Airline', 'Source', 'Date'],
                array_map(fn($r) => [
                    $r['price'],
                    $r['currency'],
                    $r['airline'],
                    $r['parser'] ?? $r['source'] ?? 'unknown',
                    $r['departure'] ?? '-'
                ], $results)
            );
            
            $this->info("Total: " . count($results) . " results");
            
        } else {
            // Тестирование конкретного парсера
            $this->testSpecificParser($parserName, $route, $manager);
        }

        return 0;
    }

    private function testSpecificParser(string $name, Route $route, ParserManager $manager): void
    {
        $parsers = $manager->getAvailableParsers();
        $parserClass = null;

        foreach ($parsers as $p) {
            if (strtolower($p['name']) === strtolower($name) || 
                str_contains(strtolower($p['class']), strtolower($name))) {
                $parserClass = $p['class'];
                break;
            }
        }

        if (!$parserClass) {
            $this->error("Parser '{$name}' not found");
            $this->info("Available: " . implode(', ', array_column($parsers, 'name')));
            return;
        }

        $this->info("Testing parser: {$parserClass}");
        
        $parser = new $parserClass(app(\App\Services\HttpClientService::class));
        
        if (!$parser->supports($route)) {
            $this->warn("Parser does not support this route");
            return;
        }

        $results = $parser->search($route, now()->addDays(7)->format('Y-m-d'));
        
        dd($results);
    }
}
