<?php

namespace App\Properties\Models;

use App\Inquiries\Models\Inquiry;
use App\Models\User;
use Database\Factories\PropertyFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Property extends Model
{
    /** @use HasFactory<PropertyFactory> */
    use HasFactory;

    protected $fillable = [
        'agent_id', 'title', 'description', 'image_url', 'type', 'listing_type', 'status', 'is_featured',
        'price', 'address', 'city', 'state', 'zip',
        'bedrooms', 'bathrooms', 'area_sqft', 'latitude', 'longitude',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_featured' => 'boolean',
        ];
    }

    protected static function newFactory(): PropertyFactory
    {
        return PropertyFactory::new();
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(PropertyImage::class)->orderBy('sort_order');
    }

    public function videos(): HasMany
    {
        return $this->hasMany(PropertyVideo::class)->orderBy('sort_order');
    }

    /** Cover image: first uploaded image, falling back to the legacy image_url. */
    public function getCoverUrlAttribute(): ?string
    {
        return $this->relationLoaded('images') && $this->images->isNotEmpty()
            ? $this->images->first()->url
            : ($this->images()->first()?->url ?? $this->image_url);
    }

    /** @param  array<string, mixed>  $filters */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['city'] ?? null, fn (Builder $q, $v) => $q->where('city', 'like', "%{$v}%"))
            ->when($filters['type'] ?? null, fn (Builder $q, $v) => $q->where('type', $v))
            ->when($filters['listing_type'] ?? null, fn (Builder $q, $v) => $q->where('listing_type', $v))
            ->when($filters['status'] ?? null, fn (Builder $q, $v) => $q->where('status', $v))
            ->when($filters['min_price'] ?? null, fn (Builder $q, $v) => $q->where('price', '>=', $v))
            ->when($filters['max_price'] ?? null, fn (Builder $q, $v) => $q->where('price', '<=', $v))
            ->when($filters['bedrooms'] ?? null, fn (Builder $q, $v) => $q->where('bedrooms', '>=', $v));
    }
}
