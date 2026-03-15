<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Auth;

use StollStack\Feature\Checkout\Contracts\CredentialResolver;

class ConfigCredentialResolver implements CredentialResolver
{
    public function resolve(?string $provider = null, mixed $context = null): Credentials
    {
        $provider ??= config('stollstack-checkout.default_provider', 'stripe');

        return match ($provider) {
            'stripe' => new Credentials(
                key: (string) env('STRIPE_KEY', ''),
                secret: (string) env('STRIPE_SECRET', ''),
                webhookSecret: env('STRIPE_WEBHOOK_SECRET'),
                accountId: null,
            ),
            default => Credentials::fromArray(
                config("stollstack-checkout.providers.{$provider}.credentials", [])
            ),
        };
    }
}
