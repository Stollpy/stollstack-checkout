<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Contracts;

use Illuminate\Database\Eloquent\Relations\MorphMany;

interface HasBilling
{
    public function billingName(): string;

    public function billingEmail(): string;

    /**
     * @return array{line1?: string, line2?: string, city?: string, state?: string, postal_code?: string, country?: string}|null
     */
    public function billingAddress(): ?array;

    public function orders(): MorphMany;

    public function isSubscribedTo(Subscribable $plan): bool;

    public function onPlan(string $planSlug): bool;

    public function hasFeature(string $feature): bool;

    public function onTrial(string $subscription = 'default'): bool;

    public function onGracePeriod(string $subscription = 'default'): bool;
}
