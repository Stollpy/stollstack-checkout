<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Price extends Model
{
    protected $table = 'checkout_prices';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'metadata' => 'array',
        ];
    }

    public function priceable(): MorphTo
    {
        return $this->morphTo();
    }
}
