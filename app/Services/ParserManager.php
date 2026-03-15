<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\FlightParserInterface;
use App\DTOs\FlightOfferDTO;
use App\Models\Route;
use App\Services\Parsers\PobedaHtmlParser;
use App\Services\Parsers\PobedaParser;
use App\Services\Parsers\PobedaApiParser;
use App\Services\Parsers\TurkishParser;
use Illuminate\Support\Facades\Log;

class ParserManager
{
    /** @var array<FlightParserInterface> */
    private array $parsers = [];

    public function __construct(
        private readonly HttpClientService $http,
        private readonly UrlGenerator $urlGenerator
    ) {
        $this->bootParsers();
    }

    private function bootParsers(): void
    {
        // DI через конструктор для каждого парсера
        $this->parsers[] = new PobedaParser(
            $this->http,
            new PobedaApiParser($this->urlGenerator),
            new PobedaHtmlParser($this->urlGenerator),
            $this->urlGenerator
        );
        
        $this->parsers[] = new TurkishParser($this->http);
    }

    /**
     * @return array<FlightOfferDTO>
     */
    public function searchAll(Route $route, string $departureDate, ?string $returnDate = null): array
    {
        $results = [];
        $parsedFrom = [];

        foreach ($this->parsers as $parser) {
            if (!$parser->supports($route)) {
                continue;
            }

            try {
                $parserName = $parser->getName();
                Log::info("Trying parser: {$parserName}", ['route' => $route->name]);

                $flights = $parser->search($route, $departureDate, $returnDate);
                
                if (!empty($flights)) {
                    $results = array_merge($results, $flights);
                    $parsedFrom[] = $parserName;
                    Log::info("Parser {$parserName} found " . count($flights) . " flights");
                }

            } catch (\Throwable $e) {
                Log::error("Parser failed", [
                    'parser' => get_class($parser),
                    'error' => $e->getMessage()
                ]);
            }

            usleep(500_000); // 500ms между парсерами
        }

        Log::info("Total flights from parsers", [
            'route' => $route->name,
            'parsers' => $parsedFrom,
            'count' => count($results)
        ]);

        return $results;
    }

    /**
     * @return array<array{name: string, class: string}>
     */
    public function getAvailableParsers(): array
    {
        return array_map(
            fn ($p) => ['name' => $p->getName(), 'class' => get_class($p)],
            $this->parsers
        );
    }

    public function registerParser(FlightParserInterface $parser): void
    {
        $this->parsers[] = $parser;
    }
}
