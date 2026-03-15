<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Actions\Product;

use StollStack\Feature\Checkout\Models\AbstractProduct;

class DeleteProductAction
{
    public function execute(AbstractProduct $product): void
    {
        $product->prices()->delete();
        $product->delete();
    }
}
