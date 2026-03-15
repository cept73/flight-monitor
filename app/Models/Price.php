<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $route_id
 * @property float $price
 * @property string $currency
 * @property string $airline
 * @property string $source
 * @property ?string $external_link
 * @property ?Carbon $departure_date
 * @property bool $is_deal
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Route $route
 */
class Price extends Model
{
    use HasFactory;

    protected $fillable = [
        'route_id',
        'price',
        'currency',
        'airline',
        'source',
        'external_link',
        'departure_date',
        'is_deal',
    ];

    protected $casts = [
        'price' => 'float',
        'departure_date' => 'datetime',
        'is_deal' => 'boolean',
    ];

    public function route(): BelongsTo
    {
        return $this->belongsTo(Route::class);
    }

    /**
     * Scope: Недавние записи
     */
    public function scopeRecent(Builder $query, int $days = 30): Builder
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }

    /**
     * Scope: Только сделки
     */
    public function scopeDeals(Builder $query): Builder
    {
        return $query->where('is_deal', true);
    }

    /**
     * Получить цену в форматированном виде
     */
    public function formattedPrice(): string
    {
        return number_format($this->price, 0, '', ' ');
    }
}
