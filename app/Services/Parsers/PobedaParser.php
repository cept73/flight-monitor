<?php

declare(strict_types=1);

namespace App\Services\Parsers;

use App\Contracts\FlightParserInterface;
use App\DTOs\FlightOfferDTO;
use App\Models\Route;
use App\Services\HttpClientService;
use App\Services\UrlGenerator;
use Illuminate\Support\Facades\Log;

/**
 * OCP: Стратегии парсинга вынесены в отдельные классы
 * SRP: Только координация запросов
 */
class PobedaParser implements FlightParserInterface
{
    private const SUPPORTED_ORIGINS = ['MOW', 'LED', 'AER'];
    private const SUPPORTED_DESTINATIONS = ['IST', 'AYT', 'DLM'];
    private const AIRPORT_MAP = [
        'MOW' => 'VKO',
        'LED' => 'LED',
        'AER' => 'AER',
        'IST' => 'IST',
        'AYT' => 'AYT',
        'DLM' => 'DLM',
    ];

    public function __construct(
        private readonly HttpClientService $http,
        private readonly PobedaApiParser $apiParser,
        private readonly PobedaHtmlParser $htmlParser,
        private readonly UrlGenerator $urlGenerator
    ) {
    }

    public function getName(): string
    {
        return 'Pobeda Airlines';
    }

    public function supports(Route $route): bool
    {
        $origin = strtoupper($route->origin);
        $destination = strtoupper($route->destination);

        $forward = in_array($origin, self::SUPPORTED_ORIGINS, true) 
                && in_array($destination, self::SUPPORTED_DESTINATIONS, true);
        
        $backward = in_array($origin, self::SUPPORTED_DESTINATIONS, true) 
                 && in_array($destination, self::SUPPORTED_ORIGINS, true);

        return $forward || $backward;
    }

    /**
     * @return array<FlightOfferDTO>
     */
    public function search(Route $route, string $departureDate, ?string $returnDate = null): array
    {
        $origin = $this->convertAirport($route->origin);
        $destination = $this->convertAirport($route->destination);

        $results = $this->fetchLeg($origin, $destination, $departureDate);

        if ($returnDate !== null) {
            $results = array_merge(
                $results,
                $this->fetchLeg($destination, $origin, $returnDate)
            );
        }

        return $results;
    }

    /**
     * @return array<FlightOfferDTO>
     */
    private function fetchLeg(string $origin, string $destination, string $date): array
    {
        $apiResult = $this->tryApi($origin, $destination, $date);
        
        if (!empty($apiResult)) {
            return $apiResult;
        }

        Log::info("Pobeda API failed, trying HTML fallback", compact('origin', 'destination'));
        
        return $this->tryHtml($origin, $destination, $date);
    }

    /**
     * @return array<FlightOfferDTO>
     */
    private function tryApi(string $origin, string $destination, string $date): array
    {
        $url = "https://ticket.pobeda.aero/api/v1/flights/search";
        
        $response = $this->http->post($url, [
            'origin' => $origin,
            'destination' => $destination,
            'departureDate' => $date,
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
        ], [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'Origin' => 'https://pobeda.aero',
            'Referer' => 'https://pobeda.aero/',
        ]);

        if ($response === null || !$this->apiParser->supports($response)) {
            return [];
        }

        return $this->apiParser->parse($response, [
            'origin' => $origin,
            'destination' => $destination
        ]);
    }

    /**
     * @return array<FlightOfferDTO>
     */
    private function tryHtml(string $origin, string $destination, string $date): array
    {
        $url = "https://ticket.pobeda.aero/book/{$origin}-{$destination}/{$date}";
        $html = $this->http->getHtml($url);

        if ($html === null) {
            return [];
        }

        return $this->htmlParser->parse($html, $url, $date);
    }

    private function convertAirport(string $iataCode): string
    {
        return self::AIRPORT_MAP[strtoupper($iataCode)] ?? $iataCode;
    }
}
