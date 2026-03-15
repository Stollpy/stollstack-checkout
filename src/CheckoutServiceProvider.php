<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout;

use Illuminate\Support\ServiceProvider;
use StollStack\Feature\Checkout\Contracts\CredentialResolver;
use StollStack\Feature\Checkout\Contracts\PaymentProvider;

class CheckoutServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/stollstack-checkout.php', 'stollstack-checkout');

        $this->app->singleton(CheckoutFeature::class);

        $this->app->singleton(CredentialResolver::class, function () {
            $resolverClass = config('stollstack-checkout.credential_resolver');

            return new $resolverClass;
        });

        $this->app->singleton(CheckoutManager::class, function ($app) {
            return new CheckoutManager($app->make(CredentialResolver::class));
        });

        $this->app->bind(PaymentProvider::class, function () {
            $providerName = config('stollstack-checkout.default_provider', 'stripe');
            $class = config("stollstack-checkout.providers.{$providerName}.class");

            return new $class;
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/stollstack-checkout.php' => config_path('stollstack-checkout.php'),
            ], 'stollstack-checkout-config');

            $cashierMigrations = [];
            $cashierPath = base_path('vendor/laravel/cashier/database/migrations');

            if (is_dir($cashierPath)) {
                $cashierMigrations[$cashierPath] = database_path('migrations');
            }

            $this->publishes(array_merge($cashierMigrations, [
                __DIR__.'/../database/migrations/' => database_path('migrations'),
            ]), 'stollstack-checkout-migrations');

            $this->publishes([
                __DIR__.'/../skills/' => base_path(config('stollstack.skills_path', '.cursor/skills')),
            ], 'stollstack-skills');
        }
    }
}
