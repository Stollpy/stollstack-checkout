<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Concerns;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Laravel\Cashier\Billable;
use StollStack\Feature\Checkout\Contracts\Subscribable;

/**
 * Trait for models that are billable (User, Team, etc.).
 *
 * Implements HasBilling and wraps Laravel Cashier's Billable trait.
 */
trait InteractsWithBilling
{
    use Billable;

    public function billingName(): string
    {
        return $this->name;
    }

    public function billingEmail(): string
    {
        return $this->email;
    }

    public function billingAddress(): ?array
    {
        return null;
    }

    public function orders(): MorphMany
    {
        return $this->morphMany(config('stollstack-checkout.models.order'), 'billable');
    }

    public function isSubscribedTo(Subscribable $plan): bool
    {
        return $this->subscribed($plan->subscriptionName());
    }

    public function onPlan(string $planSlug): bool
    {
        $subscriptionModel = config('stollstack-checkout.models.subscription');
        $plan = $subscriptionModel::where('slug', $planSlug)->first();

        if (! $plan) {
            return false;
        }

        $providerPriceIds = $plan->prices()->whereNotNull('provider_price_id')
            ->pluck('provider_price_id')
            ->toArray();

        foreach ($providerPriceIds as $priceId) {
            if ($this->subscribedToPrice($priceId)) {
                return true;
            }
        }

        return false;
    }

    public function hasFeature(string $feature): bool
    {
        $subscriptionModel = config('stollstack-checkout.models.subscription');
        $priceModel = config('stollstack-checkout.models.price');

        foreach ($this->subscriptions()->where('stripe_status', 'active')->get() as $cashierSub) {
            $localPrice = $priceModel::where('provider_price_id', $cashierSub->stripe_price)->first();

            if (! $localPrice) {
                continue;
            }

            $plan = $subscriptionModel::find($localPrice->priceable_id);

            if ($plan && in_array($feature, $plan->features())) {
                return true;
            }
        }

        return false;
    }

    public function onTrial(string $subscription = 'default'): bool
    {
        return $this->subscription($subscription)?->onTrial() ?? false;
    }

    public function onGracePeriod(string $subscription = 'default'): bool
    {
        return $this->subscription($subscription)?->onGracePeriod() ?? false;
    }
}
