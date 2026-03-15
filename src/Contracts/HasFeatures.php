<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Contracts;

interface HasFeatures
{
    /**
     * @return array<string>
     */
    public function features(): array;

    public function hasFeature(string $feature): bool;
}
