<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Actions\Subscription;

use StollStack\Feature\Checkout\CheckoutManager;
use StollStack\Feature\Checkout\Contracts\HasBilling;
use StollStack\Feature\Checkout\Events\SubscriptionCanceled;

class CancelSubscriptionAction
{
    public function __construct(
        protected CheckoutManager $manager,
    ) {}

    public function execute(HasBilling $billable, string $name = 'default'): void
    {
        $this->manager->cancelSubscription($billable, $name);

        SubscriptionCanceled::dispatch($billable, $name);
    }
}
