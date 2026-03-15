<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Actions\Checkout;

use Illuminate\Support\Str;
use StollStack\Feature\Checkout\CheckoutManager;
use StollStack\Feature\Checkout\Contracts\Purchasable;
use StollStack\Feature\Checkout\Dto\CheckoutSessionDto;

class CreateGuestCheckoutSessionAction
{
    public function __construct(
        protected CheckoutManager $manager,
    ) {}

    public function execute(Purchasable $item, array $options = []): CheckoutSessionDto
    {
        $currency = $options['currency'] ?? config('stollstack-checkout.default_currency', 'eur');
        $email = $options['email'] ?? null;

        $session = $this->manager->guestCheckout($item, $options);

        $guestModel = config('stollstack-checkout.models.guest_customer');
        $guest = null;

        if ($email) {
            $guest = $guestModel::firstOrCreate(
                ['email' => $email],
                ['session_token' => Str::random(64)],
            );
        }

        $orderModel = config('stollstack-checkout.models.order');
        $orderModel::create([
            'guest_customer_id' => $guest?->id,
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
