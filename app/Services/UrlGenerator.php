<?php

declare(strict_types=1);

namespace App\Services;

/**
 * SRP: Генерация URL-ов вынесена отдельно
 * OCP: Легко добавлять новые генераторы через конфиг
 */
class UrlGenerator
{
    private const PROVIDERS = [
        'aviasales' => 'https://www.aviasales.ru/search/{origin}{departure}{destination}{return}1',
        'pobeda' => 'https://pobeda.aero/book?origin={origin}&destination={destination}&departure={departure}&adults=1',
    ];

    public function generate(
        string $provider,
        string $origin,
        string $destination,
        ?string $departureDate = null,
        ?string $returnDate = null
    ): string {
        $template = self::PROVIDERS[$provider] ?? self::PROVIDERS['aviasales'];

        $replacements = [
            '{origin}' => $origin,
            '{destination}' => $destination,
            '{departure}' => $departureDate ?? now()->addDays(7)->format('Y-m-d'),
            '{return}' => $returnDate ?? now()->addDays(14)->format('Y-m-d'),
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $template);
    }

    /**
     * Формат даты для Aviasales (d.m.Y без разделителей)
     */
    public function aviasalesFormat(\DateTimeInterface $date): string
    {
        return $date->format('d.m.Y');
    }
}
