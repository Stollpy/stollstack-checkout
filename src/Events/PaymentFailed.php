<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Events;

use Illuminate\Foundation\Events\Dispatchable;
use StollStack\Feature\Checkout\Models\Order;

class PaymentFailed
{
    use Dispatchable;

    public function __construct(
        public readonly Order $order,
        public readonly mixed $billable,
        public readonly string $reason,
    ) {}
}
