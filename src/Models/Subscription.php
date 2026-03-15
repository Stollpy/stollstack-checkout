<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Models;

use StollStack\Feature\Checkout\Concerns\HasSubscribable;
use StollStack\Feature\Checkout\Contracts\Subscribable;

/**
 * Represents a subscription plan (the product definition).
 *
 * Not to be confused with Laravel\Cashier\Subscription which represents
 * an active subscription record for a billable entity.
 */
class Subscription extends AbstractProduct implements Subscribable
{
    use HasSubscribable;

    protected $table = 'checkout_subscriptions';

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'trial_days' => 'integer',
            'grace_days' => 'integer',
            'interval_count' => 'integer',
            'features_list' => 'array',
        ]);
    }

    public function isRecurring(): bool
    {
        return true;
    }
}
