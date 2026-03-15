<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Providers;

use Illuminate\Http\Request;
use Laravel\Cashier\Cashier;
use StollStack\Feature\Checkout\Auth\Credentials;
use StollStack\Feature\Checkout\Contracts\HasBilling;
use StollStack\Feature\Checkout\Contracts\Purchasable;
use StollStack\Feature\Checkout\Contracts\Subscribable;
use StollStack\Feature\Checkout\Dto\CheckoutSessionDto;
use StollStack\Feature\Checkout\Dto\SubscriptionDto;
use StollStack\Feature\Checkout\Http\Middleware\VerifyWebhookSignature;
use Stripe\PaymentIntent;
use Stripe\Price as StripePrice;
use Stripe\Product as StripeProduct;
use Stripe\Stripe;
use Symfony\Component\HttpFoundation\Response;

class StripeProvider extends AbstractProvider
{
    public function boot(Credentials $credentials): void
    {
        parent::boot($credentials);
        Stripe::setApiKey($credentials->secret);
    }

    public function webhookMiddleware(): array
    {
        return [VerifyWebhookSignature::class];
    }

    public function createPaymentIntent(HasBilling $billable, Purchasable $item, array $options = []): CheckoutSessionDto
    {
        $this->ensureBooted();

        $currency = $options['currency'] ?? config('stollstack-checkout.default_currency', 'eur');
        $amount = $item->getPrice($currency);

        $intent = PaymentIntent::create([
            'amount' => $amount,
            'currency' => $currency,
            'metadata' => array_merge(
                $item->purchasableMetadata(),
                $options['metadata'] ?? [],
            ),
            'customer' => $billable->stripeId() ?: $billable->createAsStripeCustomer()->id,
        ]);

        return new CheckoutSessionDto(
            id: $intent->id,
            url: null,
            client_secret: $intent->client_secret,
            status: $intent->status,
            amount: $amount,
            currency: $currency,
        );
    }

    public function createGuestPaymentIntent(Purchasable $item, array $options = []): CheckoutSessionDto
    {
        $this->ensureBooted();

        $currency = $options['currency'] ?? config('stollstack-checkout.default_currency', 'eur');
        $amount = $item->getPrice($currency);

        $intent = PaymentIntent::create([
            'amount' => $amount,
            'currency' => $currency,
            'metadata' => array_merge(
                $item->purchasableMetadata(),
                ['guest' => true],
                $options['metadata'] ?? [],
            ),
        ]);

        return new CheckoutSessionDto(
            id: $intent->id,
            url: null,
            client_secret: $intent->client_secret,
            status: $intent->status,
            amount: $amount,
            currency: $currency,
        );
    }

    public function createSubscription(HasBilling $billable, Subscribable $plan, array $options = []): SubscriptionDto
    {
        $this->ensureBooted();

        $currency = $options['currency'] ?? config('stollstack-checkout.default_currency', 'eur');

        $localPrice = null;
        if (method_exists($plan, 'prices')) {
            $localPrice = $plan->prices()->where('currency', $currency)->first();
        }

        if (! $localPrice?->provider_price_id) {
            $this->syncProduct($plan);

            if (method_exists($plan, 'prices')) {
                $localPrice = $plan->prices()->where('currency', $currency)->first();
            }
        }

        if (! $localPrice?->provider_price_id) {
            throw new \RuntimeException(
                "Cannot create subscription: no synced price for currency [{$currency}] on plan [{$plan->purchasableName()}]."
            );
        }

        $subscription = $billable
            ->newSubscription($plan->subscriptionName(), $localPrice->provider_price_id)
            ->when($plan->trialDays(), fn ($sub) => $sub->trialDays($plan->trialDays()))
            ->create();

        return new SubscriptionDto(
            name: $subscription->type,
            status: $subscription->stripe_status,
            plan_name: $plan->purchasableName(),
            plan_slug: method_exists($plan, 'getAttribute') ? $plan->getAttribute('slug') : null,
            current_period_end: $subscription->asStripeSubscription()->current_period_end
                ? date('Y-m-d H:i:s', $subscription->asStripeSubscription()->current_period_end)
                : null,
            trial_ends_at: $subscription->trial_ends_at?->toDateTimeString(),
            ends_at: $subscription->ends_at?->toDateTimeString(),
            is_on_grace_period: $subscription->onGracePeriod(),
            is_on_trial: $subscription->onTrial(),
        );
    }

    public function cancelSubscription(HasBilling $billable, string $name = 'default'): void
    {
        $this->ensureBooted();
        $billable->subscription($name)?->cancel();
    }

    public function resumeSubscription(HasBilling $billable, string $name = 'default'): void
    {
        $this->ensureBooted();
        $billable->subscription($name)?->resume();
    }

    public function swapSubscription(HasBilling $billable, string $name, Subscribable $newPlan): void
    {
        $this->ensureBooted();

        $currency = config('stollstack-checkout.default_currency', 'eur');
        $localPrice = null;

        if (method_exists($newPlan, 'prices')) {
            $localPrice = $newPlan->prices()->where('currency', $currency)->first();
        }

        if (! $localPrice?->provider_price_id) {
            $this->syncProduct($newPlan);
            if (method_exists($newPlan, 'prices')) {
                $localPrice = $newPlan->prices()->where('currency', $currency)->first();
            }
        }

        $billable->subscription($name)?->swap($localPrice->provider_price_id);
    }

    public function billingPortalUrl(HasBilling $billable, ?string $returnUrl = null): string
    {
        $this->ensureBooted();

        return $billable->billingPortalUrl($returnUrl ?? config('app.url'));
    }

    public function handleWebhook(Request $request): Response
    {
        return response()->json(['received' => true]);
    }

    public function syncProduct(Purchasable $product): array
    {
        $this->ensureBooted();

        $providerProductId = method_exists($product, 'providerProductId')
            ? $product->providerProductId()
            : null;

        if ($providerProductId) {
            $stripeProduct = StripeProduct::update($providerProductId, [
                'name' => $product->purchasableName(),
                'description' => $product->purchasableDescription() ?: null,
            ]);
        } else {
            $stripeProduct = StripeProduct::create([
                'name' => $product->purchasableName(),
                'description' => $product->purchasableDescription() ?: null,
                'metadata' => $product->purchasableMetadata(),
            ]);

            if (method_exists($product, 'update')) {
                $product->update(['provider_product_id' => $stripeProduct->id]);
            }
        }

        $syncedPriceIds = [];

        if (method_exists($product, 'prices')) {
            foreach ($product->prices()->whereNull('provider_price_id')->get() as $price) {
                $stripePriceData = [
                    'product' => $stripeProduct->id,
                    'unit_amount' => $price->amount,
                    'currency' => $price->currency,
                ];

                if ($product->isRecurring() && $product instanceof Subscribable) {
                    $stripePriceData['recurring'] = [
                        'interval' => $product->billingInterval(),
                        'interval_count' => $product->intervalCount(),
                    ];
                }

                $stripePrice = StripePrice::create($stripePriceData);
                $price->update(['provider_price_id' => $stripePrice->id]);
                $syncedPriceIds[] = $stripePrice->id;
            }
        }

        return [
            'product_id' => $stripeProduct->id,
            'price_ids' => $syncedPriceIds,
        ];
    }
}
