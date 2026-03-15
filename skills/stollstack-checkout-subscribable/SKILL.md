---
name: stollstack-checkout-subscribable
description: Step-by-step guide to make any Eloquent model a subscription plan with the StollStack Checkout package. Use when the user wants to create subscription plans, implement the Subscribable interface, or add recurring billing.
---

# Make a Model Subscribable (Subscription Plan)

## Before you start — ask the user

1. **Model name**: What is the subscription plan model? (e.g. `Plan`, `Membership`, `Tier`)
2. **Existing or new model?**: Does the model already exist?
3. **Extend base Subscription or standalone?**: The package provides a `Subscription` model. Does the user want to extend it, replace it, or make a completely independent model subscribable?
4. **Features**: What feature slugs does each plan grant? (e.g. `api-access`, `priority-support`)
5. **Trial period?**: Do plans have a trial period?
6. **Grace period?**: Do plans have a grace period after cancellation?
7. **Billing intervals**: Monthly? Yearly? Both as separate plans?

## Option A: Use the built-in Subscription model (simplest)

The package ships with `StollStack\Feature\Checkout\Models\Subscription` that has everything built-in.

```php
use StollStack\Feature\Checkout\Models\Subscription;

// Create plans directly
Subscription::create([
    'name' => 'Pro Monthly',
    'slug' => 'pro-monthly',
    'description' => 'All features, billed monthly',
    'billing_interval' => 'month',
    'interval_count' => 1,
    'trial_days' => 14,
    'grace_days' => 7,
    'features_list' => ['api-access', 'priority-support', 'advanced-analytics'],
    'is_active' => true,
]);

// Add prices
$plan = Subscription::where('slug', 'pro-monthly')->first();
$plan->prices()->createMany([
    ['currency' => 'eur', 'amount' => 2900],  // 29.00 EUR/month
    ['currency' => 'usd', 'amount' => 3200],  // 32.00 USD/month
]);
```

## Option B: Extend the Subscription model (recommended for custom logic)

### Step 1: Create the model

```php
<?php
declare(strict_types=1);
namespace App\Models;

use StollStack\Feature\Checkout\Models\Subscription as BaseSubscription;

class Plan extends BaseSubscription
{
    protected $table = 'checkout_subscriptions'; // reuse same table or create your own

    // Add custom scopes
    public function scopePopular($query)
    {
        return $query->where('is_popular', true);
    }

    // Override features if you want dynamic feature resolution
    public function features(): array
    {
        return array_merge(
            parent::features(),
            $this->computeDynamicFeatures(),
        );
    }
}
```

### Step 2: Register in config

```php
// config/stollstack-checkout.php
'models' => [
    'subscription' => \App\Models\Plan::class,
    // ...
],
```

### Step 3 (optional): Add migration for custom columns

```php
Schema::table('checkout_subscriptions', function (Blueprint $table) {
    $table->boolean('is_popular')->default(false)->after('is_active');
    $table->integer('max_team_members')->nullable()->after('features_list');
});
```

## Option C: Standalone model (implements Subscribable directly)

For a completely custom model that doesn't extend `AbstractProduct`.

### Step 1: Implement Subscribable + use HasSubscribable

```php
<?php
declare(strict_types=1);
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use StollStack\Feature\Checkout\Contracts\Subscribable;
use StollStack\Feature\Checkout\Concerns\HasSubscribable;
use StollStack\Feature\Checkout\Models\Price;

class Membership extends Model implements Subscribable
{
    use HasSubscribable;

    protected $casts = [
        'features_list' => 'array',
        'trial_days' => 'integer',
        'grace_days' => 'integer',
        'interval_count' => 'integer',
    ];

    // REQUIRED: HasSubscribable includes HasPurchasable which calls $this->prices()
    public function prices(): MorphMany
    {
        return $this->morphMany(
            config('stollstack-checkout.models.price', Price::class),
            'priceable'
        );
    }

    public function purchasableName(): string
    {
        return $this->name;
    }

    public function purchasableDescription(): string
    {
        return $this->description ?? '';
    }
}
```

### Step 2: Create migration

```php
Schema::create('memberships', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('slug')->unique();
    $table->text('description')->nullable();
    $table->string('billing_interval')->default('month');  // day, week, month, year
    $table->integer('interval_count')->default(1);
    $table->integer('trial_days')->nullable();
    $table->integer('grace_days')->nullable();
    $table->json('features_list')->nullable();
    $table->boolean('is_active')->default(true);
    $table->string('provider_product_id')->nullable()->index();
    $table->json('metadata')->nullable();
    $table->integer('sort_order')->default(0);
    $table->timestamps();
});
```

## Creating a subscription for a user

```php
use StollStack\Feature\Checkout\CheckoutManager;

$manager = app(CheckoutManager::class);
$plan = Subscription::where('slug', 'pro-monthly')->first();

$dto = $manager->subscribe($user, $plan, ['currency' => 'eur']);
// $dto is a SubscriptionDto with name, status, plan_name, trial_ends_at, etc.
```

## Feature gating

Once a user is subscribed, you can check features in code or middleware:

```php
// In code
$user->hasFeature('api-access');    // true if any active plan has this feature
$user->onPlan('pro-monthly');       // true if subscribed to this plan

// In middleware (routes)
Route::middleware('billing.active')->group(...);          // any active subscription
Route::middleware('billing.active:pro-monthly')->group(...); // specific plan
```

## Subscribable interface reference

| Method | Return | Default (HasSubscribable) | Description |
|--------|--------|--------------------------|-------------|
| `subscriptionName()` | `string` | `$this->slug` | Cashier subscription name |
| `billingInterval()` | `string` | `$this->billing_interval` | `day`, `week`, `month`, `year` |
| `intervalCount()` | `int` | `$this->interval_count` | e.g. 3 for quarterly |
| `trialDays()` | `?int` | `$this->trial_days` | Trial period in days |
| `graceDays()` | `?int` | `$this->grace_days` | Grace period in days |
| `features()` | `array<string>` | `$this->features_list` | Feature slugs |
| `purchasableName()` | `string` | — | Must be implemented |
| `purchasableDescription()` | `string` | — | Must be implemented |
| `getPrice(?string)` | `int` | via `prices()` morph | Amount in cents |
| `getSupportedCurrencies()` | `array` | via `prices()` morph | ISO 4217 codes |
| `isRecurring()` | `bool` | `true` | Always true for subscriptions |
