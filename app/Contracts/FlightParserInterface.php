<?php

namespace App\Contracts;

use App\Models\Route;

interface FlightParserInterface
{
    /**
     * Название парсера
     */
    public function getName(): string;

    /**
     * Поддерживает ли маршрут
     */
    public function supports(Route $route): bool;

    /**
     * Поиск рейсов
     * @return array<array{price: float, currency: string, airline: string, departure: string, link: string}>
     */
    public function search(Route $route, string $departureDate, ?string $returnDate = null): array;
}
