<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property ?int $monitor_group_id
 * @property string $origin
 * @property string $destination
 * @property string $name
 * @property bool $is_active
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property ?MonitorGroup $monitorGroup
 * @property \Illuminate\Database\Eloquent\Collection<int, Price> $prices
 */
class Route extends Model
{
    use HasFactory;

    protected $fillable = [
        'origin',
        'destination',
        'name',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function prices(): HasMany
    {
        return $this->hasMany(Price::class);
    }

    public function monitorGroup(): BelongsTo
    {
        return $this->belongsTo(MonitorGroup::class);
    }

    /**
     * Scope: Только активные маршруты
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope: По кодам аэропортов
     */
    public function scopeByAirports(
        Builder $query,
        string $origin,
        string $destination
    ): Builder {
        return $query
            ->where('origin', strtoupper($origin))
            ->where('destination', strtoupper($destination));
    }

    /**
     * Полный код маршрута (XXX-YYY)
     */
    public function getCodeAttribute(): string
    {
        return "{$this->origin}-{$this->destination}";
    }
}
