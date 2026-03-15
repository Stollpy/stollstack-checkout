<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Facades;

use Illuminate\Support\Facades\Facade;
use StollStack\Feature\Checkout\CheckoutFeature;

class Checkout extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return CheckoutFeature::class;
    }
}
