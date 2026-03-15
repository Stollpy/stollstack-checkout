<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class GuestCustomer extends Model
{
    protected $table = 'checkout_guest_customers';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'converted_at' => 'datetime',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(
            config('stollstack-checkout.models.order', Order::class),
            'guest_customer_id',
        );
    }

    public function user(): MorphTo
    {
        return $this->morphTo();
    }

    public function isConverted(): bool
    {
        return $this->converted_at !== null;
    }
}
