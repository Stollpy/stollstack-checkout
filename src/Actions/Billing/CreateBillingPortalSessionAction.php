<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Actions\Billing;

use StollStack\Feature\Checkout\CheckoutManager;
use StollStack\Feature\Checkout\Contracts\HasBilling;

class CreateBillingPortalSessionAction
{
    public function __construct(
        protected CheckoutManager $manager,
    ) {}

    public function execute(HasBilling $billable, ?string $returnUrl = null): string
    {
        return $this->manager->billingPortal($billable, $returnUrl);
    }
}
