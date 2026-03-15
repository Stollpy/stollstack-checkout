<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Events;

use Illuminate\Foundation\Events\Dispatchable;
use StollStack\Feature\Checkout\Contracts\HasBilling;
use StollStack\Feature\Checkout\Models\GuestCustomer;

class GuestConvertedToUser
{
    use Dispatchable;

    public function __construct(
        public readonly GuestCustomer $guest,
        public readonly HasBilling $user,
    ) {}
}
