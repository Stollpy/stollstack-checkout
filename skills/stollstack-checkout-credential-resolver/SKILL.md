---
name: stollstack-checkout-credential-resolver
description: Step-by-step guide to create a custom CredentialResolver for the StollStack Checkout package. Use when the user needs multi-tenant Stripe accounts, vault-based secrets, database-stored credentials, or any custom credential resolution strategy.
---

# Create a Custom Credential Resolver

## Before you start — ask the user

1. **Use case**: Why a custom resolver? Multi-tenant? Vault? Database? Per-team?
2. **Context**: What is the context passed to resolve()? (e.g. a `Team` model, a tenant ID, a `User`)
3. **Storage**: Where are credentials stored? (database, vault, env vars per tenant, config)
4. **Multiple providers?**: Does the app use multiple payment providers (e.g. Stripe for US, Mollie for EU)?

## Architecture

The credential system has 3 parts:

| Class | Role |
|-------|------|
| `Contracts\CredentialResolver` | Interface — one method: `resolve(?string $provider, mixed $context): Credentials` |
| `Auth\Credentials` | Immutable value object with `key`, `secret`, `webhookSecret`, `accountId`, `extra` |
| `Auth\ConfigCredentialResolver` | Default implementation — reads from env() / config |

The `CheckoutManager` calls `$resolver->resolve()` to get credentials before every payment operation.

## The CredentialResolver contract

```php
interface CredentialResolver
{
    public function resolve(?string $provider = null, mixed $context = null): Credentials;
}
```

- `$provider`: provider name (e.g. `'stripe'`, `'paddle'`). Null = default from config.
- `$context`: any contextual data. Typically the current tenant, team, or user.

## The Credentials value object

```php
new Credentials(
    key: 'pk_live_...',           // Public key
    secret: 'sk_live_...',        // Secret key
    webhookSecret: 'whsec_...',   // Webhook signing secret (optional)
    accountId: 'acct_...',        // Stripe Connect account ID (optional)
    extra: ['region' => 'eu'],    // Any extra data (optional)
);

// Or from an array:
Credentials::fromArray([
    'key' => '...', 'secret' => '...', 'webhook_secret' => '...', 'account_id' => '...',
]);
```

## Example A: Multi-tenant resolver (database)

Each tenant stores their Stripe keys in the database.

### Step 1: Create the resolver

```php
<?php
declare(strict_types=1);
namespace App\Services\Billing;

use App\Models\Tenant;
use StollStack\Feature\Checkout\Auth\Credentials;
use StollStack\Feature\Checkout\Contracts\CredentialResolver;

class TenantCredentialResolver implements CredentialResolver
{
    public function resolve(?string $provider = null, mixed $context = null): Credentials
    {
        $tenant = $context instanceof Tenant
            ? $context
            : tenant(); // your tenant resolver helper

        $provider ??= config('stollstack-checkout.default_provider', 'stripe');

        $config = $tenant->payment_config[$provider] ?? [];

        return new Credentials(
            key: $config['key'] ?? '',
            secret: decrypt($config['secret'] ?? ''),
            webhookSecret: isset($config['webhook_secret']) ? decrypt($config['webhook_secret']) : null,
            accountId: $config['account_id'] ?? null,
        );
    }
}
```

### Step 2: Register the resolver

**Option 1** — Via config:

```php
// config/stollstack-checkout.php
'credential_resolver' => \App\Services\Billing\TenantCredentialResolver::class,
```

**Option 2** — Via AppServiceProvider (for complex DI):

```php
// app/Providers/AppServiceProvider.php
use StollStack\Feature\Checkout\Contracts\CredentialResolver;
use App\Services\Billing\TenantCredentialResolver;

public function register(): void
{
    $this->app->singleton(CredentialResolver::class, TenantCredentialResolver::class);
}
```

## Example B: Stripe Connect resolver (marketplace)

A marketplace where each seller has a Stripe Connect account.

```php
<?php
declare(strict_types=1);
namespace App\Services\Billing;

use App\Models\User;
use StollStack\Feature\Checkout\Auth\Credentials;
use StollStack\Feature\Checkout\Contracts\CredentialResolver;

class StripeConnectResolver implements CredentialResolver
{
    public function resolve(?string $provider = null, mixed $context = null): Credentials
    {
        // Platform credentials (always the same key/secret)
        $credentials = new Credentials(
            key: (string) env('STRIPE_KEY'),
            secret: (string) env('STRIPE_SECRET'),
            webhookSecret: env('STRIPE_WEBHOOK_SECRET'),
            accountId: $context instanceof User ? $context->stripe_connect_id : null,
        );

        return $credentials;
    }
}
```

The `accountId` is used by the `StripeProvider` for Stripe Connect operations.

## Example C: Vault-based resolver (production secrets)

```php
<?php
declare(strict_types=1);
namespace App\Services\Billing;

use App\Services\VaultClient;
use StollStack\Feature\Checkout\Auth\Credentials;
use StollStack\Feature\Checkout\Contracts\CredentialResolver;

class VaultCredentialResolver implements CredentialResolver
{
    public function __construct(
        private VaultClient $vault,
    ) {}

    public function resolve(?string $provider = null, mixed $context = null): Credentials
    {
        $provider ??= config('stollstack-checkout.default_provider', 'stripe');
        $path = "secret/billing/{$provider}";

        $data = $this->vault->read($path);

        return Credentials::fromArray($data);
    }
}
```

## Example D: Multi-provider resolver

Different providers based on the user's region:

```php
public function resolve(?string $provider = null, mixed $context = null): Credentials
{
    $provider ??= $this->resolveProviderForContext($context);

    return match ($provider) {
        'stripe' => new Credentials(
            key: env('STRIPE_KEY'), secret: env('STRIPE_SECRET'),
            webhookSecret: env('STRIPE_WEBHOOK_SECRET'),
        ),
        'mollie' => new Credentials(
            key: env('MOLLIE_KEY'), secret: env('MOLLIE_SECRET'),
        ),
        default => throw new \RuntimeException("Unknown provider: {$provider}"),
    };
}

private function resolveProviderForContext(mixed $context): string
{
    if ($context instanceof User && $context->country === 'NL') {
        return 'mollie';
    }
    return 'stripe';
}
```

## How CheckoutManager uses the resolver

```php
// Inside CheckoutManager::provider()
$resolver = app(CredentialResolver::class);
$credentials = $resolver->resolve($providerName, $context);
$provider = app(PaymentProvider::class);
$provider->boot($credentials);
```

You can pass context explicitly:

```php
$manager = app(CheckoutManager::class);
$manager->provider(context: $tenant);   // passes $tenant to the resolver
$manager->checkout($billable, $product);
```

## Checklist

```
- [ ] Create a class implementing CredentialResolver
- [ ] Implement resolve() returning a Credentials value object
- [ ] Register via config or AppServiceProvider
- [ ] Ensure secrets are encrypted at rest (use decrypt() or vault)
- [ ] Test with: app(CredentialResolver::class)->resolve('stripe', $context)
```
