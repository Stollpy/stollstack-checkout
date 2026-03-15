<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Actions\Product;

use Illuminate\Support\Str;
use StollStack\Feature\Checkout\Models\AbstractProduct;

class CreateProductAction
{
    /**
     * @param  array{name: string, description?: string, is_active?: bool, metadata?: array, sort_order?: int, prices?: array<array{currency: string, amount: int}>, billing_interval?: string, interval_count?: int, trial_days?: int, grace_days?: int, features_list?: array}  $data
     * @param  string  $type  'product' or 'subscription'
     */
    public function execute(array $data, string $type = 'product'): AbstractProduct
    {
        $modelClass = config("stollstack-checkout.models.{$type}");

        $slug = $data['slug'] ?? Str::slug($data['name']);
        $prices = $data['prices'] ?? [];

        unset($data['prices'], $data['slug']);

        $product = $modelClass::create(array_merge($data, ['slug' => $slug]));

        foreach ($prices as $priceData) {
            $product->prices()->create([
                'currency' => $priceData['currency'],
                'amount' => $priceData['amount'],
                'metadata' => $priceData['metadata'] ?? null,
            ]);
        }

        return $product->load('prices');
    }
}
