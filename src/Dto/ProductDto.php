<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Dto;

use StollStack\Feature\Checkout\Models\AbstractProduct;
use StollStack\Feature\Dto\AbstractDto;

class ProductDto extends AbstractDto
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $slug,
        public readonly ?string $description,
        public readonly bool $is_recurring,
        /** @var PriceDto[] */
        public readonly array $prices,
        /** @var string[] */
        public readonly array $features,
    ) {}

    public static function fromModel(AbstractProduct $product): self
    {
        return new self(
            id: $product->id,
            name: $product->name,
            slug: $product->slug,
            description: $product->description,
            is_recurring: $product->isRecurring(),
            prices: $product->prices->map(fn ($p) => PriceDto::fromModel($p))->toArray(),
            features: method_exists($product, 'features') ? $product->features() : [],
        );
    }
}
