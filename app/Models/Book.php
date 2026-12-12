<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Book extends Model
{
    protected $fillable = [
        'category_id',
        'url',
        'upc',
        'title',
        'price_cents',
        'stock',
        'rating',
        'last_scrape_id',
    ];

    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'price_cents' => 'integer',
            'stock' => 'integer',
            'rating' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function priceHistories(): HasMany
    {
        return $this->hasMany(PriceHistory::class);
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['category'] ?? null, fn (Builder $query, string $category) => $query->whereRelation(
                'category',
                'slug',
                Str::slug($category),
            ))
            ->when(isset($filters['min_price']), fn (Builder $query) => $query->where(
                'price_cents',
                '>=',
                (int) round((float) $filters['min_price'] * 100),
            ))
            ->when(isset($filters['max_price']), fn (Builder $query) => $query->where(
                'price_cents',
                '<=',
                (int) round((float) $filters['max_price'] * 100),
            ))
            ->when(isset($filters['min_rating']), fn (Builder $query) => $query->where(
                'rating',
                '>=',
                (int) $filters['min_rating'],
            ));
    }
}
