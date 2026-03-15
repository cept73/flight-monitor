<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\DealAnalysisDTO;
use App\DTOs\FlightOfferDTO;
use App\DTOs\PriceCalendarDTO;
use App\Models\Deal;
use App\Models\MonitorGroup;
use App\Models\Route;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Сервис для batch-отправки нескольких сделок в один пост
 * Собирает сделки и отправляет "дайджест" в канал
 */
class BatchDigestService
{
    public function __construct(
        private readonly TelegramService $telegram,
        private readonly ChannelRouterService $router,
        private readonly RateLimitService $rateLimiter
    ) {
    }

    /**
     * Сохранить сделку для batch-отправки
     */
    public function queueDeal(
        FlightOfferDTO $offer,
        Route $route,
        DealAnalysisDTO $analysis,
        array $calendars
    ): Deal {
        $channelId = $this->router->resolveChannel($route);

        if (!$channelId) {
            throw new \RuntimeException('No channel resolved for route: ' . $route->name);
        }

        return Deal::create([
            'route_id' => $route->id,
            'monitor_group_id' => $route->monitor_group_id,
            'telegram_channel_id' => $channelId,
            'price' => $offer->price,
            'currency' => $offer->currency,
            'airline' => $offer->airline,
            'source' => $offer->source,
            'calendar_data' => [
                'outbound' => $calendars['outbound']->prices ?? [],
                'inbound' => $calendars['inbound']->prices ?? [],
                'best_combination' => [
                    'outbound' => $calendars['outbound']->bestDate,
                    'inbound' => $calendars['inbound']->bestDate,
                ],
            ],
            'reasons' => $analysis->reasons,
            'status' => Deal::STATUS_PENDING,
            'departure_date' => $offer->departure,
            'return_date' => $this->findReturnDate($calendars['inbound']),
        ]);
    }

    /**
     * Отправить все pending сделки для канала одним сообщением
     */
    public function sendDigestForChannel(string $channelId, bool $force = false): bool
    {
        // Проверяем rate limit (если не force)
        if (!$force) {
            $cooldown = $this->getCooldownForChannel($channelId);
            
            if (!$this->rateLimiter->canSendToChannel($channelId, $cooldown)) {
                $nextTime = $this->rateLimiter->getNextAllowedTime($channelId, $cooldown);
                Log::info("Rate limit for {$channelId}, next allowed: {$nextTime}");
                return false;
            }
        }

        $deals = Deal::pending()
            ->byChannel($channelId)
            ->with(['route', 'monitorGroup'])
            ->orderBy('price')
            ->limit(10) // Максимум 10 сделок в одном дайджесте
            ->get();

        if ($deals->isEmpty()) {
            Log::info("No pending deals for channel: {$channelId}");
            return false;
        }

        // Проверяем минимальное количество сделок для отправки
        $minDeals = $this->getMinDealsForChannel($channelId);
        if ($deals->count() < $minDeals && !$force) {
            Log::info("Not enough deals for {$channelId}: {$deals->count()}/{$minDeals}");
            return false;
        }

        $message = $this->formatDigestMessage($deals);

        $success = $this->telegram->postDigest($message, $channelId);

        if ($success) {
            $deals->each->markAsSent();
            $this->rateLimiter->markSent($channelId);
            Log::info("Sent digest to {$channelId} with {$deals->count()} deals");
        } else {
            $deals->each->markAsFailed();
            Log::error("Failed to send digest to {$channelId}");
        }

        return $success;
    }

    /**
     * Получить cooldown для канала (из настроек группы или дефолт)
     */
    private function getCooldownForChannel(string $channelId): int
    {
        $group = MonitorGroup::where('telegram_channel_id', $channelId)->first();
        return $group?->settings['cooldown_hours'] ?? 6; // дефолт 6 часов
    }

    /**
     * Минимальное количество сделок для отправки дайджеста
     */
    private function getMinDealsForChannel(string $channelId): int
    {
        $group = MonitorGroup::where('telegram_channel_id', $channelId)->first();
        return $group?->settings['min_deals_for_digest'] ?? 1;
    }

    /**
     * Отправить дайджест по всем каналам
     *
     * @return array<string, bool> [channel_id => success]
     */
    public function sendAllDigests(): array
    {
        $channels = Deal::pending()
            ->distinct()
            ->pluck('telegram_channel_id');

        $results = [];

        foreach ($channels as $channelId) {
            $results[$channelId] = $this->sendDigestForChannel($channelId);
        }

        return $results;
    }

    /**
     * @param Collection<int, Deal> $deals
     */
    private function formatDigestMessage(Collection $deals): string
    {
        $firstDeal = $deals->first();
        $groupName = $firstDeal?->monitorGroup?->name ?? 'Выгодные билеты';

        $lines = [
            "🔥 <b>{$groupName}</b>",
            '📍 Найдены выгодные направления:',
            '',
        ];

        foreach ($deals as $index => $deal) {
            $num = $index + 1;
            $price = number_format($deal->price, 0, '', ' ');
            $departure = $deal->departure_date?->format('d.m') ?? '?';
            $return = $deal->return_date?->format('d.m') ?? '?';

            $lines[] = sprintf(
                "%d️⃣ <b>%s</b>",
                $num,
                $this->escapeHtml($deal->route->name)
            );
            $lines[] = "   💰 {$price} ₽ ({$deal->airline})";
            $lines[] = "   📅 {$departure} → {$return}";
            $lines[] = sprintf(
                "   🎯 <i>%s</i>",
                $this->escapeHtml(implode(', ', $deal->reasons))
            );
            $lines[] = '';
        }

        $lines[] = '🔗 Нажмите на направление для поиска билетов';

        return implode("\n", $lines);
    }

    private function escapeHtml(string $text): string
    {
        return htmlspecialchars($text, ENT_HTML5, 'UTF-8');
    }

    private function findReturnDate(?PriceCalendarDTO $inboundCalendar): ?Carbon
    {
        if (!$inboundCalendar) {
            return null;
        }

        $bestDate = $inboundCalendar->bestDate;
        if ($bestDate) {
            return Carbon::parse($bestDate);
        }

        $dates = array_keys($inboundCalendar->prices);
        if (empty($dates)) {
            return null;
        }

        return Carbon::parse($dates[0]);
    }

    /**
     * Очистить старые (уже отправленные) сделки
     */
    public function cleanupOldDeals(int $daysToKeep = 7): int
    {
        $deleted = Deal::query()
            ->whereIn('status', [Deal::STATUS_SENT, Deal::STATUS_FAILED])
            ->where('created_at', '<', now()->subDays($daysToKeep))
            ->delete();

        Log::info("Cleaned up {$deleted} old deals");

        return $deleted;
    }
}
