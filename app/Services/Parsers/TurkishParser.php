<?php

namespace App\Services\Parsers;

use App\Contracts\FlightParserInterface;
use App\Models\Route;
use App\Services\HttpClientService;
use Illuminate\Support\Facades\Log;

/**
 * Парсер для Turkish Airlines (thy.com)
 * Через их поисковый API или мобильное API
 */
class TurkishParser implements FlightParserInterface
{
    private HttpClientService $http;
    private string $baseUrl = 'https://www.turkishairlines.com';
    private string $apiUrl = 'https://api.turkishairlines.com';

    public function __construct(HttpClientService $http)
    {
        $this->http = $http;
    }

    public function getName(): string
    {
        return 'Turkish Airlines';
    }

    public function supports(Route $route): bool
    {
        // Turkish летает практически везде
        // Основная база в IST, но есть рейсы и из других городов
        $turkishHubs = ['IST', 'ESB', 'AYT', 'ADB', 'DLM']; // Турецкие аэропорты
        
        $origin = strtoupper($route->origin);
        $destination = strtoupper($route->destination);

        return in_array($origin, $turkishHubs) || in_array($destination, $turkishHubs);
    }

    public function search(Route $route, string $departureDate, ?string $returnDate = null): array
    {
        try {
            // Turkish использует сложную сессионную логику
            // Нужно получить сессию через widget API
            $session = $this->getSession();
            
            if (!$session) {
                return [];
            }

            $payload = [
                'flightList' => [
                    [
                        'departure' => [
                            'airport' => ['code' => $route->origin],
                            'date' => $departureDate
                        ],
                        'arrival' => [
                            'airport' => ['code' => $route->destination]
                        ]
                    ]
                ],
                'passengerList' => [
                    ['type' => 'ADULT', 'count' => 1]
                ],
                'cabinClass' => 'ECONOMY'
            ];

            if ($returnDate) {
                $payload['flightList'][] = [
                    'departure' => [
                        'airport' => ['code' => $route->destination],
                        'date' => $returnDate
                    ],
                    'arrival' => [
                        'airport' => ['code' => $route->origin]
                    ]
                ];
            }

            $response = $this->http->post(
                "{$this->apiUrl}/flight/search",
                $payload,
                [
                    'Authorization' => "Bearer {$session['token']}",
                    'Content-Type' => 'application/json'
                ]
            );

            if (!$response) {
                return $this->parseWebsite($route, $departureDate, $returnDate);
            }

            return $this->parseApiResponse($response);

        } catch (\Exception $e) {
            Log::error("Turkish parser error", ['error' => $e->getMessage()]);
            return [];
        }
    }

    private function getSession(): ?array
    {
        // Получаем анонимный токен
        $response = $this->http->get("{$this->apiUrl}/auth/anonymous");
        
        if ($response && isset($response['token'])) {
            return $response;
        }

        return null;
    }

    private function parseApiResponse(array $data): array
    {
        $flights = [];
        $offers = $data['data']['flightOffer'] ?? [];

        foreach ($offers as $offer) {
            $price = $offer['totalPrice']['amount'] ?? 0;
            $currency = $offer['totalPrice']['currency'] ?? 'TRY';
            
            // Конвертируем TRY → RUB примерно (можно улучшить)
            if ($currency === 'TRY') {
                $price = $price * 2.8; // примерный курс
                $currency = 'RUB';
            }

            $flights[] = [
                'price' => (float) $price,
                'currency' => $currency,
                'airline' => 'Turkish Airlines',
                'departure' => $offer['itineraries'][0]['segments'][0]['departure']['at'] ?? null,
                'link' => 'https://www.turkishairlines.com/en-int/flights/booking/',
                'parser' => 'turkish',
            ];
        }

        return $flights;
    }

    /**
     * Fallback: парсинг сайта через селекторы
     */
    private function parseWebsite(Route $route, string $departureDate, ?string $returnDate): array
    {
        // Turkish блокирует простые запросы, нужен браузер
        // Это упрощенная версия
        Log::info("Turkish API failed, website parsing not implemented");
        return [];
    }
}
