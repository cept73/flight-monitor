<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Найденные сделки, ожидающие отправки
 * (для batch-режима)
 *
 * @property int $id
 * @property int $route_id
 * @property int $monitor_group_id
 * @property ?string $telegram_channel_id
 * @property float $price
 * @property string $currency
 * @property string $airline
 * @property string $source
 * @property array $calendar_data
 * @property array $reasons
 * @property string $status pending|sent|failed
 * @property ?\Carbon\Carbon $departure_date
 * @property ?\Carbon\Carbon $return_date
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property Route $route
 * @property MonitorGroup $monitorGroup
 */
class Deal extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_SENT = 'sent';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'route_id',
        'monitor_group_id',
        'telegram_channel_id',
        'price',
        'currency',
        'airline',
        'source',
        'calendar_data',
        'reasons',
        'status',
        'departure_date',
        'return_date',
    ];

    protected $casts = [
        'price' => 'float',
        'calendar_data' => 'array',
        'reasons' => 'array',
        'departure_date' => 'datetime',
        'return_date' => 'datetime',
    ];

    public function route(): BelongsTo
    {
        return $this->belongsTo(Route::class);
    }

    public function monitorGroup(): BelongsTo
    {
        return $this->belongsTo(MonitorGroup::class);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeByChannel(Builder $query, string $channelId): Builder
    {
        return $query->where('telegram_channel_id', $channelId);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function markAsSent(): void
    {
        $this->update(['status' => self::STATUS_SENT]);
    }

    public function markAsFailed(): void
    {
        $this->update(['status' => self::STATUS_FAILED]);
    }
}
