<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Order extends Model
{
    protected $table = 'checkout_orders';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'metadata' => 'array',
        ];
    }

    // ---- Relations ----

    public function billable(): MorphTo
    {
        return $this->morphTo();
    }

    public function purchasable(): MorphTo
    {
        return $this->morphTo();
    }

    public function guestCustomer(): BelongsTo
    {
        return $this->belongsTo(
            config('stollstack-checkout.models.guest_customer', GuestCustomer::class),
        );
    }

    // ---- Scopes ----

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', 'completed');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function scopeFailed(Builder $query): Builder
    {
        return $query->where('status', 'failed');
    }

    public function scopeForBillable(Builder $query, Model $billable): Builder
    {
        return $query->where('billable_type', $billable->getMorphClass())
            ->where('billable_id', $billable->getKey());
    }
}
