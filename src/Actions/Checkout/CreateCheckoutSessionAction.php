<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Actions\Checkout;

use StollStack\Feature\Checkout\CheckoutManager;
use StollStack\Feature\Checkout\Contracts\HasBilling;
use StollStack\Feature\Checkout\Contracts\Purchasable;
use StollStack\Feature\Checkout\Dto\CheckoutSessionDto;
use StollStack\Feature\Checkout\Models\Order;

class CreateCheckoutSessionAction
{
    public function __construct(
        protected CheckoutManager $manager,
    ) {}

    public function execute(HasBilling $billable, Purchasable $item, array $options = []): CheckoutSessionDto
    {
        $currency = $options['currency'] ?? config('stollstack-checkout.default_currency', 'eur');

        $session = $this->manager->checkout($billable, $item, $options);

        $orderModel = config('stollstack-checkout.models.order');
        $orderModel::create([
            'billable_type' => $billable->getMorphClass(),
            'billable_id' => $billable->getKey(),
            'purchasable_type' => $item instanceof \Illuminate\Database\Eloquent\Model ? $item->getMorphClass() : null,
            'purchasable_id' => $item instanceof \Illuminate\Database\Eloquent\Model ? $item->getKey() : null,
            'provider_session_id' => $session->id,
            'status' => 'pending',
            'amount' => $session->amount,
            'currency' => $currency,
            'metadata' => $options['metadata'] ?? null,
        ]);

        return $session;
    }
}
