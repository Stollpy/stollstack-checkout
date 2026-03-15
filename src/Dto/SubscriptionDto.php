<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Dto;

use StollStack\Feature\Dto\AbstractDto;

class SubscriptionDto extends AbstractDto
{
    public function __construct(
        public readonly string $name,
        public readonly string $status,
        public readonly ?string $plan_name,
        public readonly ?string $plan_slug,
        public readonly ?string $current_period_end,
        public readonly ?string $trial_ends_at,
        public readonly ?string $ends_at,
        public readonly bool $is_on_grace_period,
        public readonly bool $is_on_trial,
    ) {}
}
