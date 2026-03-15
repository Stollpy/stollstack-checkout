<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Actions\Subscription;

use StollStack\Feature\Checkout\CheckoutManager;
use StollStack\Feature\Checkout\Contracts\HasBilling;
use StollStack\Feature\Checkout\Events\SubscriptionResumed;

class ResumeSubscriptionAction
{
    public function __construct(
        protected CheckoutManager $manager,
    ) {}

    public function execute(HasBilling $billable, string $name = 'default'): void
    {
        $this->manager->resumeSubscription($billable, $name);

        SubscriptionResumed::dispatch($billable, $name);
    }
}
