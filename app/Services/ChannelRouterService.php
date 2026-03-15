<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\MonitorGroup;
use App\Models\Route;

/**
 * SRP: Определение канала для публикации на основе маршрута
 */
class ChannelRouterService
{
    /**
     * Получить канал для маршрута
     */
    public function resolveChannel(Route $route): ?string
    {
        if ($route->monitorGroup) {
            return $route->monitorGroup->telegram_channel_id;
        }

        // Fallback на дефолтный канал из конфига
        return config('services.telegram.channel_id');
    }

    /**
     * Получить группу мониторинга для пары стран
     */
    public function getGroupByCountries(string $from, string $to): ?MonitorGroup
    {
        $fromUpper = strtoupper($from);
        $toUpper = strtoupper($to);

        return MonitorGroup::where(function ($query) use ($fromUpper, $toUpper) {
            $query->where('country_from', $fromUpper)
                  ->where('country_to', $toUpper);
        })->orWhere(function ($query) use ($fromUpper, $toUpper) {
            // Также проверяем обратное направление
            $query->where('country_from', $toUpper)
                  ->where('country_to', $fromUpper);
        })->where('is_active', true)->first();
    }

    /**
     * Получить настройки для маршрута
     */
    public function getSettings(Route $route): array
    {
        $group = $route->monitorGroup;
        
        if (!$group) {
            return [
                'min_discount' => 30,
                'days_window' => 3,
                'show_chart' => true,
            ];
        }

        return [
            'min_discount' => $group->getMinDiscountPercent(),
            'days_window' => $group->getDaysWindow(),
            'show_chart' => $group->showChart(),
            'channel' => $group->telegram_channel_id,
        ];
    }
}
