<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Actions\Subscription;

use StollStack\Feature\Checkout\CheckoutManager;
use StollStack\Feature\Checkout\Contracts\HasBilling;
use StollStack\Feature\Checkout\Contracts\Subscribable;
use StollStack\Feature\Checkout\Events\SubscriptionSwapped;

class SwapSubscriptionAction
{
    public function __construct(
        protected CheckoutManager $manager,
    ) {}

    public function execute(HasBilling $billable, string $name, Subscribable $oldPlan, Subscribable $newPlan): void
    {
        $this->manager->swapSubscription($billable, $name, $newPlan);

        SubscriptionSwapped::dispatch($billable, $oldPlan, $newPlan);
    }
}
