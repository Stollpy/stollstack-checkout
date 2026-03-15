<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Concerns;

use RuntimeException;

/**
 * Default implementations for the Purchasable interface.
 *
 * Expects the model to have a prices() MorphMany relationship.
 */
trait HasPurchasable
{
    public function purchasableMetadata(): array
    {
        return [];
    }

    public function isRecurring(): bool
    {
        return false;
    }

    public function getPrice(?string $currency = null): int
    {
        $currency ??= config('stollstack-checkout.default_currency', 'eur');
        $price = $this->prices()->where('currency', $currency)->first();

        if (! $price) {
            throw new RuntimeException(
                "No price found for currency [{$currency}] on [{$this->purchasableName()}]."
            );
        }

        return $price->amount;
    }

    public function getSupportedCurrencies(): array
    {
        return $this->prices()->pluck('currency')->unique()->values()->toArray();
    }
}
