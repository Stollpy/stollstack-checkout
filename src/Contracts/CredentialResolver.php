<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Contracts;

use StollStack\Feature\Checkout\Auth\Credentials;

interface CredentialResolver
{
    /**
     * Resolve payment provider credentials for the given context.
     *
     * @param  string|null  $provider  Provider name (e.g. 'stripe'). Null = default.
     * @param  mixed  $context  Contextual data (e.g. tenant, team, user).
     */
    public function resolve(?string $provider = null, mixed $context = null): Credentials;
}
