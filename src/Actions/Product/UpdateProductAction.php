<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Actions\Product;

use StollStack\Feature\Checkout\Models\AbstractProduct;

class UpdateProductAction
{
    /**
     * @param  array{name?: string, slug?: string, description?: string, is_active?: bool, metadata?: array, sort_order?: int, prices?: array<array{currency: string, amount: int}>, billing_interval?: string, interval_count?: int, trial_days?: int, grace_days?: int, features_list?: array}  $data
     */
    public function execute(AbstractProduct $product, array $data): AbstractProduct
    {
        $prices = $data['prices'] ?? null;
        unset($data['prices']);

        $product->update($data);

        if ($prices !== null) {
            foreach ($prices as $priceData) {
                $product->prices()->updateOrCreate(
                    ['currency' => $priceData['currency']],
                    [
                        'amount' => $priceData['amount'],
                        'metadata' => $priceData['metadata'] ?? null,
                        'provider_price_id' => null,
                    ],
                );
            }
        }

        return $product->load('prices');
    }
}
