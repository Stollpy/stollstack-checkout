<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Providers;

use RuntimeException;
use StollStack\Feature\Checkout\Auth\Credentials;
use StollStack\Feature\Checkout\Contracts\PaymentProvider;

abstract class AbstractProvider implements PaymentProvider
{
    protected ?Credentials $credentials = null;

    public function boot(Credentials $credentials): void
    {
        $this->credentials = $credentials;
    }

    protected function ensureBooted(): void
    {
        if ($this->credentials === null) {
            throw new RuntimeException(
                'Payment provider has not been booted. Call boot() with credentials first.'
            );
        }
    }

    public function webhookMiddleware(): array
    {
        return [];
    }
}
