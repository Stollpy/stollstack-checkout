<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout;

use Illuminate\Support\Facades\Route;
use StollStack\Feature\Checkout\Http\Controllers\WebhookController;
use StollStack\Feature\Checkout\Http\Middleware\EnsureActiveSubscription;
use StollStack\Feature\Checkout\Http\Middleware\EnsureBillingConfigured;
use StollStack\Feature\Concerns\HasConfigurableMiddleware;
use StollStack\Feature\Feature;

class CheckoutFeature extends Feature
{
    use HasConfigurableMiddleware;

    public function name(): string
    {
        return 'checkout';
    }

    public function dependencies(): array
    {
        return [];
    }

    public function middlewareAliases(): array
    {
        return [
            'billing.active' => EnsureActiveSubscription::class,
            'billing.configured' => EnsureBillingConfigured::class,
        ];
    }

    public function menuItems(string $menu): array
    {
        if ($menu !== 'system') {
            return [];
        }

        if (! class_exists(\StollStack\Feature\Menu\Components\MenuItem::class)) {
            return [];
        }

        return [
            \StollStack\Feature\Menu\Components\MenuItem::make(
                label: 'Billing',
                icon: 'credit_card',
                href: '/billing',
                role: 'administrator,developer,member'
            ),
        ];
    }

    protected static function defaultMiddleware(): array
    {
        return ['auth', 'verified'];
    }

    protected function registerRoutes(): void
    {
        if (config('stollstack-checkout.routes.web.enabled', true)) {
            Route::middleware(config('stollstack-checkout.routes.web.middleware', ['web']))
                ->prefix(config('stollstack-checkout.routes.web.prefix', ''))
                ->group(__DIR__.'/../routes/web.php');
        }

        if (config('stollstack-checkout.routes.api.enabled', false)) {
            Route::middleware(config('stollstack-checkout.routes.api.middleware', ['api']))
                ->prefix(config('stollstack-checkout.routes.api.prefix', 'api'))
                ->group(__DIR__.'/../routes/api.php');
        }

        $this->registerWebhookRoutes();
    }

    protected function registerWebhookRoutes(): void
    {
        foreach (config('stollstack-checkout.providers', []) as $name => $providerConfig) {
            $providerClass = $providerConfig['class'] ?? null;

            if (! $providerClass) {
                continue;
            }

            $webhookPath = $providerConfig['webhook']['path']
                ?? config('stollstack-checkout.routes.webhook.path', '/checkout/webhook');

            $configuredMiddleware = $providerConfig['webhook']['middleware'] ?? [];

            if (empty($configuredMiddleware) && class_exists($providerClass)) {
                $provider = app($providerClass);
                $configuredMiddleware = $provider->webhookMiddleware();
            }

            Route::middleware(array_merge(['api'], $configuredMiddleware))
                ->post($webhookPath, [WebhookController::class, 'handle'])
                ->name("checkout.webhook.{$name}");
        }
    }
}
