<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Events;

use Illuminate\Foundation\Events\Dispatchable;
use StollStack\Feature\Checkout\Contracts\HasBilling;

class SubscriptionCanceled
{
    use Dispatchable;

    public function __construct(
        public readonly HasBilling $billable,
        public readonly string $subscriptionName,
    ) {}
}
