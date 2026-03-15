<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Contracts;

interface Subscribable extends Purchasable
{
    public function subscriptionName(): string;

    /**
     * @return string One of 'day', 'week', 'month', 'year'.
     */
    public function billingInterval(): string;

    public function intervalCount(): int;

    public function trialDays(): ?int;

    public function graceDays(): ?int;

    /**
     * @return array<string> Feature slugs granted by this plan.
     */
    public function features(): array;
}
