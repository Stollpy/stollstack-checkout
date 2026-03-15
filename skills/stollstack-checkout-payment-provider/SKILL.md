---
name: stollstack-checkout-payment-provider
description: Step-by-step guide to add a custom payment provider (Paddle, Mollie, custom gateway) to the StollStack Checkout package. Use when the user needs to support a payment provider other than Stripe.
---

# Add a Custom Payment Provider

## Before you start — ask the user

1. **Provider name**: Which provider? (e.g. Paddle, Mollie, PayPal, custom gateway)
2. **Laravel package?**: Is there a community Laravel package for this provider? (e.g. `laravel/cashier-paddle`)
3. **Webhook verification**: How does the provider verify webhooks? (HMAC signature, IP whitelist, API key, none)
4. **Capabilities**: Does the provider support subscriptions, billing portal, invoices?
5. **Credentials**: What credentials are needed? (API key, secret, merchant ID, etc.)

## Architecture

| Class | Role |
|-------|------|
| `Contracts\PaymentProvider` | Interface — all providers must implement this |
| `Providers\AbstractProvider` | Base class with `boot()` / `ensureBooted()` helpers |
| `Providers\StripeProvider` | Reference implementation |

## The PaymentProvider contract

```php
interface PaymentProvider
{
    public function boot(Credentials $credentials): void;
    public function createPaymentIntent(HasBilling $billable, Purchasable $item, array $options = []): CheckoutSessionDto;
    public function createGuestPaymentIntent(Purchasable $item, array $options = []): CheckoutSessionDto;
    public function createSubscription(HasBilling $billable, Subscribable $plan, array $options = []): SubscriptionDto;
    public function cancelSubscription(HasBilling $billable, string $name = 'default'): void;
    public function resumeSubscription(HasBilling $billable, string $name = 'default'): void;
    public function swapSubscription(HasBilling $billable, string $name, Subscribable $newPlan): void;
    public function billingPortalUrl(HasBilling $billable, ?string $returnUrl = null): string;
    public function handleWebhook(Request $request): Response;
    public function syncProduct(Purchasable $product): array;
    public function webhookMiddleware(): array;
}
```

## Step-by-step: Create a Paddle provider

### Step 1: Install the SDK

```bash
composer require paddle/paddle-php-sdk
```

### Step 2: Create the provider class

```php
<?php
declare(strict_types=1);
namespace App\Providers\Billing;

use Illuminate\Http\Request;
use StollStack\Feature\Checkout\Auth\Credentials;
use StollStack\Feature\Checkout\Contracts\HasBilling;
use StollStack\Feature\Checkout\Contracts\Purchasable;
use StollStack\Feature\Checkout\Contracts\Subscribable;
use StollStack\Feature\Checkout\Dto\CheckoutSessionDto;
use StollStack\Feature\Checkout\Dto\SubscriptionDto;
use StollStack\Feature\Checkout\Providers\AbstractProvider;
use Symfony\Component\HttpFoundation\Response;

class PaddleProvider extends AbstractProvider
{
    private mixed $client;

    public function boot(Credentials $credentials): void
    {
        parent::boot($credentials);

        // Initialize your SDK with the credentials
        $this->client = new \Paddle\SDK\Paddle(
            apiKey: $credentials->secret,
            options: new \Paddle\SDK\Options(
                environment: app()->isProduction()
                    ? \Paddle\SDK\Environment::PRODUCTION
                    : \Paddle\SDK\Environment::SANDBOX,
            ),
        );
    }

    public function webhookMiddleware(): array
    {
        // Return middleware classes for webhook authentication
        return [\App\Http\Middleware\VerifyPaddleWebhook::class];
    }

    public function createPaymentIntent(
        HasBilling $billable,
        Purchasable $item,
        array $options = [],
    ): CheckoutSessionDto {
        $this->ensureBooted();

        $currency = $options['currency'] ?? config('stollstack-checkout.default_currency', 'eur');
        $amount = $item->getPrice($currency);

        // Implement Paddle checkout session creation
        // Return a CheckoutSessionDto
        return new CheckoutSessionDto(
            id: 'txn_...',
            url: 'https://checkout.paddle.com/...', // Paddle provides a hosted checkout URL
            client_secret: null,
            status: 'pending',
            amount: $amount,
            currency: $currency,
        );
    }

    public function createGuestPaymentIntent(Purchasable $item, array $options = []): CheckoutSessionDto
    {
        $this->ensureBooted();
        // Similar to createPaymentIntent but without customer
        // ...
    }

    public function createSubscription(
        HasBilling $billable,
        Subscribable $plan,
        array $options = [],
    ): SubscriptionDto {
        $this->ensureBooted();
        // Create Paddle subscription
        // ...
    }

    public function cancelSubscription(HasBilling $billable, string $name = 'default'): void
    {
        $this->ensureBooted();
        // Cancel via Paddle API
    }

    public function resumeSubscription(HasBilling $billable, string $name = 'default'): void
    {
        $this->ensureBooted();
        // Resume via Paddle API
    }

    public function swapSubscription(HasBilling $billable, string $name, Subscribable $newPlan): void
    {
        $this->ensureBooted();
        // Swap plan via Paddle API
    }

    public function billingPortalUrl(HasBilling $billable, ?string $returnUrl = null): string
    {
        $this->ensureBooted();
        // Paddle may use a different billing portal pattern
        return 'https://...';
    }

    public function handleWebhook(Request $request): Response
    {
        // Process Paddle webhook events
        return response()->json(['received' => true]);
    }

    public function syncProduct(Purchasable $product): array
    {
        $this->ensureBooted();

        // Create / update the product on Paddle
        // Sync prices for each currency
        // Update local provider_product_id and provider_price_id

        return [
            'product_id' => 'pro_...',
            'price_ids' => ['pri_...'],
        ];
    }
}
```

### Step 3: Create webhook verification middleware (if needed)

```php
<?php
declare(strict_types=1);
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class VerifyPaddleWebhook
{
    public function handle(Request $request, Closure $next)
    {
        $signature = $request->header('Paddle-Signature');

        if (! $this->isValid($signature, $request->getContent())) {
            abort(403, 'Invalid webhook signature.');
        }

        return $next($request);
    }

    private function isValid(?string $signature, string $payload): bool
    {
        // Implement Paddle signature verification
        // See Paddle docs for HMAC verification
        return true;
    }
}
```

### Step 4: Register the provider in config

```php
// config/stollstack-checkout.php
'default_provider' => 'paddle',  // or keep 'stripe' and switch per context

'providers' => [
    'stripe' => [
        'class' => \StollStack\Feature\Checkout\Providers\StripeProvider::class,
        'webhook' => [
            'path' => '/checkout/webhook/stripe',
            'middleware' => [],
        ],
    ],
    'paddle' => [
        'class' => \App\Providers\Billing\PaddleProvider::class,
        'webhook' => [
            'path' => '/checkout/webhook/paddle',
            'middleware' => [],
        ],
    ],
],
```

### Step 5: Add credentials for the new provider

In your `CredentialResolver` (or `ConfigCredentialResolver` via config):

```php
// For ConfigCredentialResolver, add to config:
'providers' => [
    'paddle' => [
        'class' => PaddleProvider::class,
        'credentials' => [
            'key' => env('PADDLE_CLIENT_TOKEN'),
            'secret' => env('PADDLE_API_KEY'),
            'webhook_secret' => env('PADDLE_WEBHOOK_SECRET'),
        ],
        'webhook' => [...],
    ],
],
```

And in `.env`:
```env
PADDLE_CLIENT_TOKEN=ctk_...
PADDLE_API_KEY=pdl_...
PADDLE_WEBHOOK_SECRET=pdl_ntfset_...
```

### Step 6 (optional): Register via AppServiceProvider for DI

If you want the container to resolve `PaymentProvider` to your custom provider:

```php
use StollStack\Feature\Checkout\Contracts\PaymentProvider;
use App\Providers\Billing\PaddleProvider;

$this->app->bind(PaymentProvider::class, PaddleProvider::class);
```

## DTOs to return

All providers must return these DTOs:

### CheckoutSessionDto

```php
new CheckoutSessionDto(
    id: 'txn_123',                    // Provider transaction ID
    url: 'https://checkout.pad...',   // Hosted checkout URL (null if client-side)
    client_secret: null,              // Client secret for JS SDK (Stripe uses this)
    status: 'pending',                // 'pending', 'completed', 'failed'
    amount: 2900,                     // Amount in cents
    currency: 'eur',                  // ISO 4217
);
```

### SubscriptionDto

```php
new SubscriptionDto(
    name: 'pro-monthly',
    status: 'active',
    plan_name: 'Pro Monthly',
    plan_slug: 'pro-monthly',
    current_period_end: '2026-04-12 00:00:00',
    trial_ends_at: '2026-03-26 00:00:00',
    ends_at: null,
    is_on_grace_period: false,
    is_on_trial: true,
);
```

## Checklist

```
- [ ] Install provider SDK
- [ ] Create provider class extending AbstractProvider
- [ ] Implement all PaymentProvider interface methods
- [ ] Create webhook verification middleware
- [ ] Register in config providers array
- [ ] Add credentials (env or CredentialResolver)
- [ ] Test: app(CheckoutManager::class)->provider('paddle')
```
