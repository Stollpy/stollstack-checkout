<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Concerns;

/**
 * Default implementations for the Subscribable interface.
 *
 * Expects the model to have columns: slug, billing_interval, interval_count,
 * trial_days, grace_days, features_list.
 */
trait HasSubscribable
{
    use HasPurchasable;

    public function isRecurring(): bool
    {
        return true;
    }

    public function subscriptionName(): string
    {
        return $this->slug ?? 'default';
    }

    public function billingInterval(): string
    {
        return $this->billing_interval ?? 'month';
    }

    public function intervalCount(): int
    {
        return $this->interval_count ?? 1;
    }

    public function trialDays(): ?int
    {
        return $this->trial_days;
    }

    public function graceDays(): ?int
    {
        return $this->grace_days;
    }

    public function features(): array
    {
        return $this->features_list ?? [];
    }
}
