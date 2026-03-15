---
name: stollstack-checkout-init
description: Step-by-step guide to initialize and configure the StollStack Checkout package. Use when the user wants to set up billing/payments for the first time, activate the checkout feature, or configure Stripe.
---

# Initialize StollStack Checkout

## Before you start — ask the user these questions

1. **Billable entity**: Which model will be billed? (`User`, `Team`, or a custom model?)
2. **Provider**: Are you using Stripe? (default) Or a custom payment provider?
3. **Currency**: What is the default currency? (default: `eur`)
4. **Routes**: Do you need web routes, API routes, or both?
5. **Guest checkout**: Do you need guest checkout (users who haven't created an account)?
6. **Multi-tenant**: Does each tenant have its own Stripe account? (requires a custom CredentialResolver)

## Checklist

```
- [ ] Publish migrations
- [ ] Run migrations
- [ ] Publish config (optional)
- [ ] Add HasBilling interface + InteractsWithBilling trait to billable model
- [ ] Set STRIPE_KEY, STRIPE_SECRET, STRIPE_WEBHOOK_SECRET in .env
- [ ] Activate feature in AppServiceProvider
- [ ] Configure routes (web/api) in config if needed
- [ ] Create first product or subscription plan
```

## Step 1: Publish and run migrations

```bash
php artisan vendor:publish --tag=stollstack-checkout-migrations
php artisan migrate
```

The migrations create: `checkout_products`, `checkout_subscriptions`, `checkout_prices`, `checkout_guest_customers`, `checkout_orders`.

The user can modify these migrations BEFORE running `php artisan migrate` to add custom columns.

## Step 2: Publish config (optional)

```bash
php artisan vendor:publish --tag=stollstack-checkout-config
```

## Step 3: Configure the billable model

Add `HasBilling` interface and `InteractsWithBilling` trait to the model that pays:

```php
<?php
declare(strict_types=1);
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use StollStack\Feature\Checkout\Contracts\HasBilling;
use StollStack\Feature\Checkout\Concerns\InteractsWithBilling;

class User extends Authenticatable implements HasBilling
{
    use InteractsWithBilling;

    // InteractsWithBilling provides:
    // - billingName(), billingEmail(), billingAddress()
    // - orders(), isSubscribedTo(), onPlan(), hasFeature()
    // - onTrial(), onGracePeriod()
    // Override any of these methods to customize behavior.
}
```

If the billable is `Team` instead of `User`, apply the same pattern to the Team model.

## Step 4: Set environment variables

```env
STRIPE_KEY=pk_test_...
STRIPE_SECRET=sk_test_...
STRIPE_WEBHOOK_SECRET=whsec_...
```

## Step 5: Activate the feature

```php
// app/Providers/AppServiceProvider.php
use StollStack\Feature\Checkout\Facades\Checkout;

public function boot(): void
{
    Checkout::activate();
}
```

## Step 6: Configure routes

In `config/stollstack-checkout.php`:

```php
'routes' => [
    'web' => [
        'enabled' => true,       // set false to disable web routes
        'prefix' => '',
        'middleware' => ['web'],
    ],
    'api' => [
        'enabled' => false,      // set true to enable API routes
        'prefix' => 'api',
        'middleware' => ['api', 'auth:sanctum'],
    ],
],
```

## Step 7: Create your first product

```php
use StollStack\Feature\Checkout\Actions\Product\CreateProductAction;

// One-time product
app(CreateProductAction::class)->execute([
    'name' => 'Pro License',
    'description' => 'Lifetime access to all features',
    'prices' => [
        ['currency' => 'eur', 'amount' => 9900],   // 99.00 EUR
        ['currency' => 'usd', 'amount' => 10900],  // 109.00 USD
    ],
], type: 'product');

// Subscription plan
app(CreateProductAction::class)->execute([
    'name' => 'Pro Monthly',
    'description' => 'All features, billed monthly',
    'billing_interval' => 'month',
    'interval_count' => 1,
    'trial_days' => 14,
    'features_list' => ['api-access', 'priority-support', 'advanced-analytics'],
    'prices' => [
        ['currency' => 'eur', 'amount' => 2900],  // 29.00 EUR/month
        ['currency' => 'usd', 'amount' => 3200],  // 32.00 USD/month
    ],
], type: 'subscription');
```

## What's next?

- **Custom product model?** Read skill: `stollstack-checkout-purchasable`
- **Custom subscription model?** Read skill: `stollstack-checkout-subscribable`
- **Multi-tenant Stripe?** Read skill: `stollstack-checkout-credential-resolver`
- **Extend Order with custom columns?** Read skill: `stollstack-checkout-extend-model`
- **Add Paddle or custom provider?** Read skill: `stollstack-checkout-payment-provider`
