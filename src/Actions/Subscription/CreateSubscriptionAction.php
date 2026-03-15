<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Actions\Subscription;

use StollStack\Feature\Checkout\CheckoutManager;
use StollStack\Feature\Checkout\Contracts\HasBilling;
use StollStack\Feature\Checkout\Contracts\Subscribable;
use StollStack\Feature\Checkout\Dto\SubscriptionDto;
use StollStack\Feature\Checkout\Events\SubscriptionCreated;

class CreateSubscriptionAction
{
    public function __construct(
        protected CheckoutManager $manager,
    ) {}

    public function execute(HasBilling $billable, Subscribable $plan, array $options = []): SubscriptionDto
    {
        $dto = $this->manager->subscribe($billable, $plan, $options);

        SubscriptionCreated::dispatch($billable, $plan);

        return $dto;
    }
}
