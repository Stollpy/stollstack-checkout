<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Models;

use StollStack\Feature\Checkout\Concerns\HasPurchasable;

class Product extends AbstractProduct
{
    use HasPurchasable;

    protected $table = 'checkout_products';

    public function isRecurring(): bool
    {
        return false;
    }
}
