<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use StollStack\Feature\Checkout\Contracts\Purchasable;

abstract class AbstractProduct extends Model implements Purchasable
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'metadata' => 'array',
            'sort_order' => 'integer',
        ];
    }

    // ---- Relations ----

    public function prices(): MorphMany
    {
        return $this->morphMany(
            config('stollstack-checkout.models.price', Price::class),
            'priceable'
        );
    }

    // ---- Purchasable defaults ----

    public function purchasableName(): string
    {
        return $this->name;
    }

    public function purchasableDescription(): string
    {
        return $this->description ?? '';
    }

    abstract public function isRecurring(): bool;

    // ---- Scopes ----

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeBySlug(Builder $query, string $slug): Builder
    {
        return $query->where('slug', $slug);
    }

    // ---- Provider sync helpers ----

    public function providerProductId(): ?string
    {
        return $this->provider_product_id;
    }
}
