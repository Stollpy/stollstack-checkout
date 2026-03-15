<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Contracts;

interface Purchasable
{
    public function purchasableName(): string;

    public function purchasableDescription(): string;

    /**
     * @param  string|null  $currency  ISO 4217 code (e.g. 'eur'). Null = default currency.
     * @return int Amount in smallest currency unit (cents).
     */
    public function getPrice(?string $currency = null): int;

    /**
     * @return array<string> ISO 4217 codes this product supports.
     */
    public function getSupportedCurrencies(): array;

    /**
     * @return array<string, mixed>
     */
    public function purchasableMetadata(): array;

    public function isRecurring(): bool;
}
