<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use StollStack\Feature\Checkout\Contracts\HasBilling;
use Symfony\Component\HttpFoundation\Response;

class EnsureBillingConfigured
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof HasBilling) {
            abort(403, 'Billing is not configured for this user.');
        }

        if (! $user->hasStripeId()) {
            abort(403, 'A payment method is required. Please configure billing.');
        }

        return $next($request);
    }
}
