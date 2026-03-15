<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Группа маршрутов между странами (например: Россия-Турция)
 * Определяет канал для публикации и настройки мониторинга
 *
 * @property int $id
 * @property string $name
 * @property string $country_from
 * @property string $country_to
 * @property string $telegram_channel_id
 * @property bool $is_active
 * @property ?array $settings
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class MonitorGroup extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'country_from',
        'country_to',
        'telegram_channel_id',
        'is_active',
        'settings',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'settings' => 'array',
    ];

    public function routes(): HasMany
    {
        return $this->hasMany(Route::class);
    }

    /**
     * Окно дней для сбора цен (±N дней)
     */
    public function getDaysWindow(): int
    {
        return $this->settings['days_window'] ?? 3;
    }

    /**
     * Минимальный процент скидки для уведомления
     */
    public function getMinDiscountPercent(): int
    {
        return $this->settings['min_discount_percent'] ?? 30;
    }

    /**
     * Показывать ли график цен
     */
    public function showChart(): bool
    {
        return $this->settings['show_chart'] ?? true;
    }
}
