<?php

declare(strict_types=1);

return [

    'default_provider' => 'stripe',

    'providers' => [
        'stripe' => [
            'class' => \StollStack\Feature\Checkout\Providers\StripeProvider::class,
            'webhook' => [
                'path' => '/checkout/webhook',
                'middleware' => [],
            ],
        ],
    ],

    'credential_resolver' => \StollStack\Feature\Checkout\Auth\ConfigCredentialResolver::class,

    'default_currency' => 'eur',

    'models' => [
        'product' => \StollStack\Feature\Checkout\Models\Product::class,
        'subscription' => \StollStack\Feature\Checkout\Models\Subscription::class,
        'price' => \StollStack\Feature\Checkout\Models\Price::class,
        'order' => \StollStack\Feature\Checkout\Models\Order::class,
        'guest_customer' => \StollStack\Feature\Checkout\Models\GuestCustomer::class,
    ],

    'routes' => [
        'web' => [
            'enabled' => true,
            'prefix' => '',
            'middleware' => ['web'],
        ],
        'api' => [
            'enabled' => false,
            'prefix' => 'api',
            'middleware' => ['api', 'auth:sanctum'],
        ],
        'webhook' => [
            'path' => '/checkout/webhook',
        ],
    ],

    'guest_checkout' => [
        'enabled' => true,
        'session_lifetime' => 72,
        'cleanup_after' => 30,
    ],

    'billing' => [
        'exempt_routes' => [],
    ],

];
