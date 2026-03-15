<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Events;

use Illuminate\Foundation\Events\Dispatchable;
use StollStack\Feature\Checkout\Contracts\HasBilling;
use StollStack\Feature\Checkout\Contracts\Subscribable;

class SubscriptionSwapped
{
    use Dispatchable;

    public function __construct(
        public readonly HasBilling $billable,
        public readonly Subscribable $oldPlan,
        public readonly Subscribable $newPlan,
    ) {}
}
