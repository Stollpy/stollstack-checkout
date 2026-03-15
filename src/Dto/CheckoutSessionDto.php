<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Dto;

use StollStack\Feature\Dto\AbstractDto;

class CheckoutSessionDto extends AbstractDto
{
    public function __construct(
        public readonly string $id,
        public readonly ?string $url,
        public readonly ?string $client_secret,
        public readonly string $status,
        public readonly int $amount,
        public readonly string $currency,
    ) {}
}
