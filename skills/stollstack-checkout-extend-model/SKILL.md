---
name: stollstack-checkout-extend-model
description: Step-by-step guide to extend the built-in Order, Product, Subscription, Price, or GuestCustomer models with custom columns and logic. Use when the user wants to add business-specific columns to checkout models.
---

# Extend Checkout Models with Custom Columns

## Before you start — ask the user

1. **Which model?**: Order, Product, Subscription, Price, GuestCustomer?
2. **What columns?**: What business-specific columns do you need? (e.g. `invoice_number`, `tax_rate`, `shipping_address`)
3. **Custom logic?**: Do you need to override model methods or add scopes/relations?
4. **Replace or extend?**: Replace the default model entirely or just add columns to the existing table?

## Understanding the model system

All checkout models are resolved from config, so you can swap any of them:

```php
// config/stollstack-checkout.php
'models' => [
    'product'        => \StollStack\Feature\Checkout\Models\Product::class,
    'subscription'   => \StollStack\Feature\Checkout\Models\Subscription::class,
    'price'          => \StollStack\Feature\Checkout\Models\Price::class,
    'order'          => \StollStack\Feature\Checkout\Models\Order::class,
    'guest_customer' => \StollStack\Feature\Checkout\Models\GuestCustomer::class,
],
```

## Extend the Order model (most common)

### Step 1: Create your custom model

```php
<?php
declare(strict_types=1);
namespace App\Models;

use StollStack\Feature\Checkout\Models\Order as BaseOrder;

class Order extends BaseOrder
{
    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'tax_amount' => 'integer',
            'shipping_amount' => 'integer',
            'billing_address' => 'array',
            'shipping_address' => 'array',
        ]);
    }

    // Custom relations
    public function coupon()
    {
        return $this->belongsTo(\App\Models\Coupon::class);
    }

    // Custom scopes
    public function scopeWithTax($query)
    {
        return $query->whereNotNull('tax_amount');
    }

    // Custom accessors
    public function getTotalAttribute(): int
    {
        return $this->amount + ($this->tax_amount ?? 0) + ($this->shipping_amount ?? 0);
    }

    public function getFormattedTotalAttribute(): string
    {
        return number_format($this->total / 100, 2) . ' ' . strtoupper($this->currency);
    }
}
```

### Step 2: Create a migration for custom columns

```php
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('checkout_orders', function (Blueprint $table) {
            $table->integer('tax_amount')->nullable()->after('amount');
            $table->string('tax_rate')->nullable()->after('tax_amount');
            $table->integer('shipping_amount')->nullable()->after('tax_rate');
            $table->json('billing_address')->nullable()->after('metadata');
            $table->json('shipping_address')->nullable()->after('billing_address');
            $table->string('invoice_number')->nullable()->unique()->after('id');
            $table->foreignId('coupon_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('checkout_orders', function (Blueprint $table) {
            $table->dropColumn([
                'tax_amount', 'tax_rate', 'shipping_amount',
                'billing_address', 'shipping_address', 'invoice_number',
            ]);
            $table->dropConstrainedForeignId('coupon_id');
        });
    }
};
```

### Step 3: Register in config

```php
// config/stollstack-checkout.php
'models' => [
    'order' => \App\Models\Order::class,
    // ...
],
```

## Extend the Product model

```php
<?php
declare(strict_types=1);
namespace App\Models;

use StollStack\Feature\Checkout\Models\Product as BaseProduct;

class Product extends BaseProduct
{
    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'stock_quantity' => 'integer',
            'is_downloadable' => 'boolean',
        ]);
    }

    public function scopeInStock($query)
    {
        return $query->where('stock_quantity', '>', 0);
    }

    public function scopeDownloadable($query)
    {
        return $query->where('is_downloadable', true);
    }

    public function decrementStock(int $quantity = 1): void
    {
        $this->decrement('stock_quantity', $quantity);
    }
}
```

Migration:

```php
Schema::table('checkout_products', function (Blueprint $table) {
    $table->integer('stock_quantity')->nullable()->after('sort_order');
    $table->boolean('is_downloadable')->default(false)->after('stock_quantity');
    $table->string('download_url')->nullable()->after('is_downloadable');
});
```

## Extend the Subscription model

```php
<?php
declare(strict_types=1);
namespace App\Models;

use StollStack\Feature\Checkout\Models\Subscription as BaseSubscription;

class Plan extends BaseSubscription
{
    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'max_users' => 'integer',
            'max_storage_gb' => 'integer',
            'is_popular' => 'boolean',
        ]);
    }

    public function scopePopular($query)
    {
        return $query->where('is_popular', true);
    }

    // Dynamic feature resolution based on plan limits
    public function features(): array
    {
        $features = parent::features();

        if ($this->max_users > 10) {
            $features[] = 'unlimited-team';
        }

        return $features;
    }
}
```

## Extend the GuestCustomer model

```php
<?php
declare(strict_types=1);
namespace App\Models;

use StollStack\Feature\Checkout\Models\GuestCustomer as BaseGuestCustomer;

class GuestCustomer extends BaseGuestCustomer
{
    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'phone' => 'string',
            'shipping_address' => 'array',
        ]);
    }

    public function scopeUnconverted($query)
    {
        return $query->whereNull('converted_at');
    }
}
```

## Important notes

### Migrations: modify BEFORE running `php artisan migrate`

The recommended flow:

1. Publish migrations: `php artisan vendor:publish --tag=stollstack-checkout-migrations`
2. **Edit the published migration files** to add your custom columns directly
3. Then run: `php artisan migrate`

This avoids needing a separate alter-table migration.

### Alternatively: add columns AFTER initial migration

If migrations have already run, create a new migration:

```bash
php artisan make:migration add_custom_columns_to_checkout_orders_table
```

### Always register the custom model in config

After extending any model, update `config/stollstack-checkout.php`:

```php
'models' => [
    'product'        => \App\Models\Product::class,
    'subscription'   => \App\Models\Plan::class,
    'order'          => \App\Models\Order::class,
    'guest_customer' => \App\Models\GuestCustomer::class,
    'price'          => \StollStack\Feature\Checkout\Models\Price::class, // keep default if not customized
],
```

The checkout system resolves all models via `config('stollstack-checkout.models.xxx')`, so your custom class will be used everywhere automatically.

## Checklist

```
- [ ] Create custom model extending the base model
- [ ] Add custom casts, relations, scopes, accessors as needed
- [ ] Create migration for custom columns
- [ ] Register the custom model in config/stollstack-checkout.php
- [ ] Verify: app(config('stollstack-checkout.models.order')) instanceof YourOrder
```
