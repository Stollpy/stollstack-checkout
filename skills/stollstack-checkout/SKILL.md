---
name: stollstack-checkout
description: Explains the StollStack Checkout package, payment provider abstraction, multi-currency pricing, subscription plans, credential resolver, and extensible models. Use when modifying billing, checkout, subscriptions, or editing files in stollstack/checkout.
---

# StollStack Checkout

## Package location
`etc/lib/stollstack/checkout/` — Namespace: `StollStack\Feature\Checkout\`

## Key classes

| Class | Role |
|-------|------|
| `CheckoutFeature` | Feature class. Registers `billing.active` and `billing.configured` middleware. Configurable web/api/webhook routes |
| `CheckoutManager` | Main service. Resolves credentials, delegates to payment provider |
| `Contracts\HasBilling` | Interface for billable models (User, Team, etc.) |
| `Contracts\Purchasable` | Interface for one-time purchasable models |
| `Contracts\Subscribable` | Interface for subscription plan models (extends Purchasable) |
| `Contracts\PaymentProvider` | Provider abstraction (Stripe, Paddle, custom) |
| `Contracts\CredentialResolver` | Resolves provider credentials per context (config, DB, vault) |
| `Concerns\InteractsWithBilling` | Trait for billable models. Wraps Cashier's Billable |
| `Concerns\HasPurchasable` | Trait with defaults for Purchasable interface |
| `Concerns\HasSubscribable` | Trait with defaults for Subscribable interface |
| `Models\AbstractProduct` | Abstract base model for all products |
| `Models\Product` | One-time purchasable (extends AbstractProduct) |
| `Models\Subscription` | Subscription plan (extends AbstractProduct, implements Subscribable) |
| `Models\Price` | Multi-currency price (morph relation to any product) |
| `Models\Order` | Tracks orders (extensible via config) |
| `Models\GuestCustomer` | Guest checkout customer data |
| `Providers\StripeProvider` | Stripe implementation via Laravel Cashier |
| `Auth\Credentials` | Immutable value object for provider credentials |
| `Auth\ConfigCredentialResolver` | Default resolver: reads from env() |
| `Facades\Checkout` | Facade for CheckoutFeature |

## Architecture

- **Local-first**: Products/prices are managed locally. The provider is just a payment gateway.
- **Multi-currency**: Prices are in a dedicated `Price` model (morph), not on the product itself.
- **Credentials injectable**: `CredentialResolver` contract supports simple config, multi-tenant, vault, etc.
- **Plans = Subscribable models in DB**: Feature gating resolves dynamically via Subscription models.

## Middleware

| Alias | Class | Behavior |
|-------|-------|----------|
| `billing.active` | `EnsureActiveSubscription` | 403 if no active subscription. Supports plan param: `billing.active:pro` |
| `billing.configured` | `EnsureBillingConfigured` | 403 if no Stripe customer / payment method |

## Routes (configurable: web, api, or both)

```
POST   /checkout                    (create payment intent)
GET    /checkout/success             (success callback)
GET    /checkout/cancel              (cancel callback)
POST   /checkout/webhook            (webhook, auth per provider)
GET    /billing                      (billing dashboard)
POST   /billing/portal              (redirect to provider portal)
GET    /billing/invoices             (list invoices)
GET    /billing/invoices/{invoice}   (download PDF)
POST   /subscriptions               (create subscription)
PUT    /subscriptions/{name}/swap   (swap plan)
DELETE /subscriptions/{name}        (cancel)
POST   /subscriptions/{name}/resume (resume)
```

## Config: `config/stollstack-checkout.php`

```php
'default_provider' => 'stripe',
'providers' => ['stripe' => ['class' => StripeProvider::class, 'webhook' => [...]]],
'credential_resolver' => ConfigCredentialResolver::class,
'default_currency' => 'eur',
'models' => ['product' => ..., 'subscription' => ..., 'price' => ..., 'order' => ..., 'guest_customer' => ...],
'routes' => ['web' => ['enabled' => true], 'api' => ['enabled' => false], 'webhook' => [...]],
'guest_checkout' => ['enabled' => true, 'session_lifetime' => 72, 'cleanup_after' => 30],
```

## Related skills

| Skill | When to use |
|-------|-------------|
| `stollstack-checkout-init` | First-time setup of the checkout package |
| `stollstack-checkout-purchasable` | Make any Eloquent model purchasable (one-time) |
| `stollstack-checkout-subscribable` | Make any Eloquent model a subscription plan |
| `stollstack-checkout-credential-resolver` | Create a custom credential resolver (multi-tenant, vault, etc.) |
| `stollstack-checkout-extend-model` | Extend Order, Product, or Subscription with custom columns |
| `stollstack-checkout-payment-provider` | Add a custom payment provider (Paddle, custom gateway) |

## Modifying

- **Custom product model**: extend `AbstractProduct`, set in config `models.product`
- **Custom credential resolver**: implement `CredentialResolver`, set in config or bind in ServiceProvider
- **Custom payment provider**: implement `PaymentProvider`, add to config `providers`
- **Add webhook auth**: set `providers.stripe.webhook.middleware` (e.g. `['api.key']`)
- **Enable API routes**: set `routes.api.enabled` to `true`
- **Extend Order model**: extend `Order`, add migration, set in config `models.order`
