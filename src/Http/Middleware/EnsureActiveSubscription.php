<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use StollStack\Feature\Checkout\Contracts\HasBilling;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveSubscription
{
    public function handle(Request $request, Closure $next, ?string $plan = null): Response
    {
        $user = $request->user();

        if (! $user instanceof HasBilling) {
            abort(403, 'Billing is not configured for this user.');
        }

        if ($plan && ! $user->onPlan($plan)) {
            abort(403, "Active subscription to [{$plan}] plan is required.");
        }

        if (! $plan && $user->subscriptions()->where('stripe_status', 'active')->doesntExist()) {
            abort(403, 'An active subscription is required.');
        }

        return $next($request);
    }
}
