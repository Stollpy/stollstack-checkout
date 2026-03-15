<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout;

use StollStack\Feature\Checkout\Contracts\CredentialResolver;
use StollStack\Feature\Checkout\Contracts\HasBilling;
use StollStack\Feature\Checkout\Contracts\PaymentProvider;
use StollStack\Feature\Checkout\Contracts\Purchasable;
use StollStack\Feature\Checkout\Contracts\Subscribable;
use StollStack\Feature\Checkout\Dto\CheckoutSessionDto;
use StollStack\Feature\Checkout\Dto\SubscriptionDto;

class CheckoutManager
{
    /** @var array<string, PaymentProvider> */
    protected array $providers = [];

    public function __construct(
        protected CredentialResolver $credentialResolver,
    ) {}

    public function provider(?string $name = null, mixed $context = null): PaymentProvider
    {
        $name ??= config('stollstack-checkout.default_provider', 'stripe');

        $cacheKey = $name.':'.($context ? spl_object_id($context) : 'default');

        if (! isset($this->providers[$cacheKey])) {
            $credentials = $this->credentialResolver->resolve($name, $context);
            $provider = $this->resolveProvider($name);
            $provider->boot($credentials);
            $this->providers[$cacheKey] = $provider;
        }

        return $this->providers[$cacheKey];
    }

    public function checkout(HasBilling $billable, Purchasable $item, array $options = []): CheckoutSessionDto
    {
        return $this->provider()->createPaymentIntent($billable, $item, $options);
    }

    public function guestCheckout(Purchasable $item, array $options = []): CheckoutSessionDto
    {
        return $this->provider()->createGuestPaymentIntent($item, $options);
    }

    public function subscribe(HasBilling $billable, Subscribable $plan, array $options = []): SubscriptionDto
    {
        return $this->provider()->createSubscription($billable, $plan, $options);
    }

    public function cancelSubscription(HasBilling $billable, string $name = 'default'): void
    {
        $this->provider()->cancelSubscription($billable, $name);
    }

    public function resumeSubscription(HasBilling $billable, string $name = 'default'): void
    {
        $this->provider()->resumeSubscription($billable, $name);
    }

    public function swapSubscription(HasBilling $billable, string $name, Subscribable $newPlan): void
    {
        $this->provider()->swapSubscription($billable, $name, $newPlan);
    }

    public function billingPortal(HasBilling $billable, ?string $returnUrl = null): string
    {
        return $this->provider()->billingPortalUrl($billable, $returnUrl);
    }

    public function syncProduct(Purchasable $product): array
    {
        return $this->provider()->syncProduct($product);
    }

    public function resolveCredentialsUsing(CredentialResolver $resolver): void
    {
        $this->credentialResolver = $resolver;
        $this->providers = [];
    }

    protected function resolveProvider(string $name): PaymentProvider
    {
        $class = config("stollstack-checkout.providers.{$name}.class");

        if (! $class) {
            throw new \RuntimeException("Payment provider [{$name}] is not configured.");
        }

        return app($class);
    }
}
