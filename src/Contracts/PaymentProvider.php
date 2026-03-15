<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Contracts;

use Illuminate\Http\Request;
use StollStack\Feature\Checkout\Auth\Credentials;
use StollStack\Feature\Checkout\Dto\CheckoutSessionDto;
use StollStack\Feature\Checkout\Dto\SubscriptionDto;
use Symfony\Component\HttpFoundation\Response;

interface PaymentProvider
{
    public function boot(Credentials $credentials): void;

    public function createPaymentIntent(HasBilling $billable, Purchasable $item, array $options = []): CheckoutSessionDto;

    public function createGuestPaymentIntent(Purchasable $item, array $options = []): CheckoutSessionDto;

    public function createSubscription(HasBilling $billable, Subscribable $plan, array $options = []): SubscriptionDto;

    public function cancelSubscription(HasBilling $billable, string $name = 'default'): void;

    public function resumeSubscription(HasBilling $billable, string $name = 'default'): void;

    public function swapSubscription(HasBilling $billable, string $name, Subscribable $newPlan): void;

    public function billingPortalUrl(HasBilling $billable, ?string $returnUrl = null): string;

    public function handleWebhook(Request $request): Response;

    /**
     * Sync a local product to the payment provider.
     *
     * @return array{product_id: string, price_ids: array<string>}
     */
    public function syncProduct(Purchasable $product): array;

    /**
     * Middleware classes to apply on the webhook route for this provider.
     *
     * @return array<class-string|string>
     */
    public function webhookMiddleware(): array;
}
