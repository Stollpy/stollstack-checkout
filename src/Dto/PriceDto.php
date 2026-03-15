<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Dto;

use StollStack\Feature\Checkout\Models\Price;
use StollStack\Feature\Dto\AbstractDto;

class PriceDto extends AbstractDto
{
    public function __construct(
        public readonly int $id,
        public readonly string $currency,
        public readonly int $amount,
        public readonly string $formatted_amount,
        public readonly ?string $provider_price_id,
    ) {}

    public static function fromModel(Price $price): self
    {
        return new self(
            id: $price->id,
            currency: $price->currency,
            amount: $price->amount,
            formatted_amount: number_format($price->amount / 100, 2, '.', ''),
            provider_price_id: $price->provider_price_id,
        );
    }
}
