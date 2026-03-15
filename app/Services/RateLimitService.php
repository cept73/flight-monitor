<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Deal;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Ограничение частоты отправки (anti-spam)
 */
class RateLimitService
{
    /**
     * Проверить можно ли отправлять в канал
     */
    public function canSendToChannel(string $channelId, int $cooldownHours = 6): bool
    {
        $key = "last_deal_sent:{$channelId}";
        $lastSent = Cache::get($key);

        if ($lastSent === null) {
            return true;
        }

        $lastSentTime = Carbon::parse($lastSent);
        $nextAllowedTime = $lastSentTime->addHours($cooldownHours);

        return now()->greaterThanOrEqualTo($nextAllowedTime);
    }

    /**
     * Записать факт отправки
     */
    public function markSent(string $channelId): void
    {
        $key = "last_deal_sent:{$channelId}";
        Cache::put($key, now()->toDateTimeString(), now()->addDays(7));
    }

    /**
     * Когда можно отправить следующий
     */
    public function getNextAllowedTime(string $channelId, int $cooldownHours = 6): ?Carbon
    {
        $key = "last_deal_sent:{$channelId}";
        $lastSent = Cache::get($key);

        if ($lastSent === null) {
            return now();
        }

        return Carbon::parse($lastSent)->addHours($cooldownHours);
    }

    /**
     * Пропустить проверку (force send)
     */
    public function reset(string $channelId): void
    {
        Cache::forget("last_deal_sent:{$channelId}");
    }
}
