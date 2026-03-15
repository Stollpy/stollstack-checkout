<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Dto;

use StollStack\Feature\Dto\AbstractDto;

class InvoiceDto extends AbstractDto
{
    public function __construct(
        public readonly string $id,
        public readonly ?string $number,
        public readonly int $amount,
        public readonly string $currency,
        public readonly string $date,
        public readonly ?string $pdf_url,
        public readonly string $status,
    ) {}
}
