<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\PriceCalendarDTO;
use App\Models\Route;

/**
 * Генерация графика цен с помощью GD
 * Сохраняет PNG в storage/app/charts/
 */
class ChartGeneratorService
{
    private const WIDTH = 800;
    private const HEIGHT = 400;
    private const PADDING = 60;
    private const BAR_WIDTH = 40;

    public function __construct()
    {
        if (!extension_loaded('gd')) {
            throw new \RuntimeException('GD extension is required for chart generation');
        }
    }

    /**
     * Создать график цен
     *
     * @param array{
     *   outbound: PriceCalendarDTO,
     *   inbound: PriceCalendarDTO
     * } $calendars
     */
    public function generate(
        Route $route,
        array $calendars,
        ?int $highlightDay = null
    ): string {
        $image = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        
        // Цвета
        $bgColor = imagecolorallocate($image, 250, 250, 250);
        $gridColor = imagecolorallocate($image, 230, 230, 230);
        $textColor = imagecolorallocate($image, 50, 50, 50);
        $barColor = imagecolorallocate($image, 59, 130, 246); // blue-500
        $barBestColor = imagecolorallocate($image, 34, 197, 94); // green-500
        $highlightColor = imagecolorallocate($image, 239, 68, 68); // red-500
        
        imagefill($image, 0, 0, $bgColor);
        
        // Заголовок
        $title = "{$route->name} - Цены на {$this->getDateRangeText($calendars)}";
        $this->drawText($image, $title, self::WIDTH / 2, 25, $textColor, 14, true);
        
        // Рисуем сетку и данные
        $this->drawGrid($image, $gridColor);
        $this->drawCalendar(
            $image,
            $calendars['outbound'],
            'Туда',
            self::PADDING,
            $barColor,
            $barBestColor,
            $highlightColor,
            $highlightDay
        );
        
        $this->drawCalendar(
            $image,
            $calendars['inbound'],
            'Обратно',
            self::WIDTH / 2 + 20,
            $barColor,
            $barBestColor,
            $highlightColor,
            $highlightDay
        );
        
        // Легенда
        $this->drawLegend($image);
        
        // Сохраняем
        $path = $this->saveImage($image, $route);
        imagedestroy($image);
        
        return $path;
    }

    /**
     * @param array{outbound: PriceCalendarDTO, inbound: PriceCalendarDTO} $calendars
     */
    private function drawCalendar(
        $image,
        PriceCalendarDTO $calendar,
        string $label,
        int $xOffset,
        int $barColor,
        int $bestColor,
        int $highlightColor,
        ?int $highlightDay
    ): void {
        $textColor = imagecolorallocate($image, 50, 50, 50);
        
        // Заголовок секции
        $this->drawText($image, $label, $xOffset + 150, 55, $textColor, 12, true);
        
        $prices = $calendar->prices;
        if (empty($prices)) {
            $this->drawText($image, 'Нет данных', $xOffset + 100, 100, $textColor);
            return;
        }
        
        $chartTop = 80;
        $chartHeight = 200;
        $barWidth = 35;
        $barGap = 10;
        
        // Находим min/max для масштабирования
        $range = $calendar->range();
        $minPrice = $range['min'] ?? 0;
        $maxPrice = $range['max'] ?? 1000;
        $priceRange = max($maxPrice - $minPrice, 1000);
        
        $i = 0;
        foreach ($prices as $date => $price) {
            $x = $xOffset + 10 + ($i * ($barWidth + $barGap));
            $barHeight = (($price - $minPrice) / $priceRange) * ($chartHeight - 40) + 20;
            $y = $chartTop + $chartHeight - $barHeight;
            
            // Цвет бара
            $color = $barColor;
            if (in_array($date, $calendar->bestDays)) {
                $color = $bestColor;
            }
            if ($highlightDay !== null && $i === $highlightDay + 3) {
                $color = $highlightColor;
            }
            
            // Рисуем бар
            imagefilledrectangle($image, $x, $y, $x + $barWidth, $chartTop + $chartHeight, $color);
            
            // Цена над баром
            $priceText = number_format($price / 1000, 1) . 'k';
            $this->drawText($image, $priceText, $x + $barWidth / 2, $y - 15, $textColor, 9, true);
            
            // Дата под баром
            $dayText = substr($date, 8, 2); // DD
            $this->drawText($image, $dayText, $x + $barWidth / 2, $chartTop + $chartHeight + 15, $textColor, 9, true);
            
            $i++;
        }
    }

    private function drawGrid($image, int $color): void
    {
        // Горизонтальные линии
        for ($y = 80; $y < 300; $y += 40) {
            imageline($image, self::PADDING, $y, self::WIDTH - self::PADDING, $y, $color);
        }
    }

    private function drawLegend($image): void
    {
        $textColor = imagecolorallocate($image, 50, 50, 50);
        $blue = imagecolorallocate($image, 59, 130, 246);
        $green = imagecolorallocate($image, 34, 197, 94);
        
        $y = self::HEIGHT - 40;
        
        imagefilledrectangle($image, 200, $y - 8, 220, $y + 8, $blue);
        $this->drawText($image, 'Обычная цена', 235, $y, $textColor, 10);
        
        imagefilledrectangle($image, 380, $y - 8, 400, $y + 8, $green);
        $this->drawText($image, 'Лучшая цена', 415, $y, $textColor, 10);
    }

    private function drawText(
        $image,
        string $text,
        int $x,
        int $y,
        int $color,
        int $size = 11,
        bool $center = false
    ): void {
        $font = 2; // Встроенный шрифт
        
        if ($center) {
            $textWidth = imagefontwidth($font) * strlen($text);
            $x -= $textWidth / 2;
        }
        
        imagestring($image, $font, (int)$x, $y - 5, $text, $color);
    }

    private function saveImage($image, Route $route): string
    {
        $dir = storage_path('app/charts');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        
        $filename = sprintf(
            'chart_%s_%s_%d.png',
            strtolower($route->origin),
            strtolower($route->destination),
            time()
        );
        
        $path = $dir . '/' . $filename;
        imagepng($image, $path, 6);
        
        return $path;
    }

    /**
     * @param array{outbound: PriceCalendarDTO, inbound: PriceCalendarDTO} $calendars
     */
    private function getDateRangeText(array $calendars): string
    {
        $outDates = array_keys($calendars['outbound']->prices);
        if (empty($outDates)) {
            return 'нет данных';
        }
        
        sort($outDates);
        $start = reset($outDates);
        $end = end($outDates);
        
        return sprintf('%s - %s', 
            date('d.m', strtotime($start)),
            date('d.m', strtotime($end))
        );
    }
}
