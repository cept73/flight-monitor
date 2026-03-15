<?php

declare(strict_types=1);

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * SRP: Отправка сообщений и изображений в Telegram
 */
class TelegramService
{
    private string $botToken;

    public function __construct()
    {
        $this->botToken = config('services.telegram.bot_token') ?: '';
    }

    /**
     * Отправить сделку с картинкой
     *
     * @param array{
     *   route: string,
     *   price: float,
     *   currency: string,
     *   airline: string,
     *   departure: ?string,
     *   return_date: ?string,
     *   link: ?string,
     *   reasons: array<string>,
     *   chart_path: ?string
     * } $deal
     */
    public function postDeal(array $deal, string $channelId): bool
    {
        $message = $this->formatMessage($deal);

        if (!empty($deal['chart_path']) && file_exists($deal['chart_path'])) {
            return $this->sendPhoto($channelId, $deal['chart_path'], $message);
        }

        return $this->sendMessage($channelId, $message);
    }

    /**
     * Отправить дайджест с несколькими сделками
     */
    public function postDigest(string $message, string $channelId): bool
    {
        return $this->sendMessage($channelId, $message);
    }

    private function sendMessage(string $channelId, string $message): bool
    {
        try {
            $response = Http::post(
                "https://api.telegram.org/bot{$this->botToken}/sendMessage",
                [
                    'chat_id' => $channelId,
                    'text' => $message,
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => false
                ]
            );

            return $this->handleResponse($response, 'sendMessage');

        } catch (\Throwable $e) {
            Log::error('Telegram sendMessage error: ' . $e->getMessage());
            return false;
        }
    }

    private function sendPhoto(string $channelId, string $photoPath, string $caption): bool
    {
        try {
            $response = Http::attach(
                'photo',
                file_get_contents($photoPath),
                basename($photoPath)
            )->post(
                "https://api.telegram.org/bot{$this->botToken}/sendPhoto",
                [
                    'chat_id' => $channelId,
                    'caption' => $caption,
                    'parse_mode' => 'HTML',
                ]
            );

            return $this->handleResponse($response, 'sendPhoto');

        } catch (\Throwable $e) {
            Log::error('Telegram sendPhoto error: ' . $e->getMessage());
            return false;
        }
    }

    private function handleResponse($response, string $method): bool
    {
        if ($response->successful()) {
            Log::info("Telegram {$method} successful");
            return true;
        }

        Log::error("Telegram {$method} failed: " . $response->body());
        return false;
    }

    /**
     * @param array{
     *   route: string,
     *   price: float,
     *   currency: string,
     *   airline: string,
     *   departure: ?string,
     *   return_date: ?string,
     *   link: ?string,
     *   reasons: array<string>
     * } $deal
     */
    private function formatMessage(array $deal): string
    {
        $emoji = $this->getEmoji($deal['price']);
        $priceFormatted = number_format($deal['price'], 0, '', ' ');
        $departureFormatted = $deal['departure'] 
            ? Carbon::parse($deal['departure'])->locale('ru')->isoFormat('D MMMM')
            : 'TBD';
        $returnFormatted = $deal['return_date'] 
            ? Carbon::parse($deal['return_date'])->locale('ru')->isoFormat('D MMMM')
            : 'TBD';
        $reasonsFormatted = implode(', ', $deal['reasons']);
        $hashtag = $this->generateHashtag($deal['route']);
        $link = $deal['link'] ?? 'https://aviasales.ru';

        return <<<TEXT
{$emoji} <b>{$deal['route']}</b>

💰 <b>{$priceFormatted} {$deal['currency']}</b> за перелёт туда-обратно
✈️ {$deal['airline']}
📅 Вылет: {$departureFormatted}
🔄 Возвращение: {$returnFormatted}
🎯 {$reasonsFormatted}

🔗 <a href="{$link}">Найти билеты</a>

{$this->generateHashTags($hashtag)}
TEXT;
    }

    private function getEmoji(float $price): string
    {
        return match (true) {
            $price < 10000 => '🔥🔥🔥',
            $price < 15000 => '🔥🔥',
            default => '🔥',
        };
    }

    private function generateHashtag(string $route): string
    {
        $clean = str_replace([' ', '↔', '-'], ['_', '_', '_'], $route);
        return preg_replace('/[^a-zA-Z0-9_\x{0400}-\x{04FF}]/u', '', $clean);
    }

    private function generateHashTags(string $routeTag): string
    {
        $countryTags = [
            'Турция' => '#турция #турция2024',
            'ОАЭ' => '#оаэ #дубай',
            'Египет' => '#египет #шарм',
            'Таиланд' => '#тайланд #пхукет',
        ];

        $base = "#авиабилеты #дешевые_билеты #{$routeTag}";
        
        foreach ($countryTags as $country => $tags) {
            if (str_contains(mb_strtolower($routeTag), mb_strtolower($country))) {
                return $base . ' ' . $tags;
            }
        }

        return $base;
    }
}
