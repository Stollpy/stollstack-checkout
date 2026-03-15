---
name: stollstack-checkout-purchasable
description: Step-by-step guide to make any Eloquent model purchasable with the StollStack Checkout package. Use when the user wants to sell a custom model as a one-time product or needs to implement the Purchasable interface.
---

# Make a Model Purchasable

## Before you start — ask the user

1. **Model name**: What is the model to make purchasable? (e.g. `Course`, `License`, `Ebook`)
2. **Existing or new model?**: Does the model already exist?
3. **Extend AbstractProduct or standalone?**: Does the model extend `AbstractProduct` (comes with `prices()`, scopes, provider sync built-in) or is it a completely independent model that just needs the `Purchasable` interface?
4. **Custom columns?**: Any extra columns needed? (e.g. `max_downloads`, `license_type`)
5. **Multi-currency?**: Does this product support multiple currencies?

## Option A: Extend AbstractProduct (recommended for new product types)

This gives you `prices()` morph relation, `active` / `bySlug` scopes, and provider sync out of the box.

### Step 1: Create the model

```php
<?php
declare(strict_types=1);
namespace App\Models;

use StollStack\Feature\Checkout\Models\AbstractProduct;
use StollStack\Feature\Checkout\Concerns\HasPurchasable;

class Course extends AbstractProduct
{
    use HasPurchasable;

    protected $table = 'courses';

    public function isRecurring(): bool
    {
        return false;
    }

    // Override purchasableMetadata() to add custom metadata sent to the provider
    public function purchasableMetadata(): array
    {
        return [
            'course_id' => $this->id,
            'instructor' => $this->instructor_name,
        ];
    }
}
```

### Step 2: Create the migration

The migration MUST include the columns expected by `AbstractProduct`:

```php
Schema::create('courses', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('slug')->unique();
    $table->text('description')->nullable();
    $table->boolean('is_active')->default(true);
    $table->string('provider_product_id')->nullable()->index();
    $table->json('metadata')->nullable();
    $table->integer('sort_order')->default(0);
    $table->timestamps();

    // Custom columns
    $table->string('instructor_name')->nullable();
    $table->integer('max_students')->nullable();
});
```

### Step 3: Add prices

Prices are stored in the `checkout_prices` table via the morph relation. No column on your model.

```php
$course = Course::create([
    'name' => 'Laravel Mastery',
    'slug' => 'laravel-mastery',
    'description' => 'Full course on Laravel',
]);

// Add prices for multiple currencies
$course->prices()->createMany([
    ['currency' => 'eur', 'amount' => 4900],   // 49.00 EUR
    ['currency' => 'usd', 'amount' => 5400],   // 54.00 USD
]);
```

### Step 4 (optional): Register in config

If you want the checkout system to resolve your model class from config:

```php
// config/stollstack-checkout.php
'models' => [
    'product' => \App\Models\Course::class, // replaces default Product model
    // ...
],
```

## Option B: Standalone model (implements Purchasable directly)

For existing models where you don't want to extend `AbstractProduct`.

### Step 1: Implement the interface + trait

```php
<?php
declare(strict_types=1);
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use StollStack\Feature\Checkout\Contracts\Purchasable;
use StollStack\Feature\Checkout\Concerns\HasPurchasable;
use StollStack\Feature\Checkout\Models\Price;

class Ebook extends Model implements Purchasable
{
    use HasPurchasable;

    // REQUIRED: the HasPurchasable trait calls $this->prices()
    public function prices(): MorphMany
    {
        return $this->morphMany(
            config('stollstack-checkout.models.price', Price::class),
            'priceable'
        );
    }

    public function purchasableName(): string
    {
        return $this->title;
    }

    public function purchasableDescription(): string
    {
        return $this->summary ?? '';
    }

    public function isRecurring(): bool
    {
        return false;
    }

    // Override if you want custom metadata sent to the provider
    public function purchasableMetadata(): array
    {
        return ['ebook_id' => $this->id];
    }
}
```

### Step 2: Create prices migration (if not using the default prices table)

The default `checkout_prices` table uses a morph relation (`priceable_type`, `priceable_id`), so it works with ANY model. No extra migration needed.

Just add prices:

```php
$ebook->prices()->createMany([
    ['currency' => 'eur', 'amount' => 1500],  // 15.00 EUR
]);
```

## Option C: Manual implementation (no trait)

If you need full control, implement `Purchasable` directly without the trait:

```php
class DigitalAsset extends Model implements Purchasable
{
    public function purchasableName(): string { return $this->name; }
    public function purchasableDescription(): string { return $this->description; }
    public function purchasableMetadata(): array { return []; }
    public function isRecurring(): bool { return false; }

    public function getPrice(?string $currency = null): int
    {
        // Custom pricing logic: dynamic, tiered, etc.
        $currency ??= config('stollstack-checkout.default_currency', 'eur');
        return $this->calculateDynamicPrice($currency);
    }

    public function getSupportedCurrencies(): array
    {
        return ['eur', 'usd', 'gbp'];
    }
}
```

## Creating a checkout session for a Purchasable

```php
use StollStack\Feature\Checkout\CheckoutManager;

$manager = app(CheckoutManager::class);
$session = $manager->checkout($user, $course, ['currency' => 'eur']);
// $session is a CheckoutSessionDto with id, client_secret, amount, currency
```

## Syncing to Stripe

Products are synced lazily (on first payment) or explicitly:

```php
$manager->syncProduct($course);
// Creates Stripe Product + Stripe Prices for each currency
```

## Purchasable interface reference

| Method | Return | Description |
|--------|--------|-------------|
| `purchasableName()` | `string` | Display name |
| `purchasableDescription()` | `string` | Description |
| `getPrice(?string $currency)` | `int` | Amount in smallest unit (cents) |
| `getSupportedCurrencies()` | `array<string>` | ISO 4217 codes |
| `purchasableMetadata()` | `array` | Metadata sent to the provider |
| `isRecurring()` | `bool` | Must return `false` for one-time products |
