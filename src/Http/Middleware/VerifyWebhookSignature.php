<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use StollStack\Feature\Checkout\Auth\Credentials;
use StollStack\Feature\Checkout\Contracts\CredentialResolver;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class VerifyWebhookSignature
{
    public function __construct(
        protected CredentialResolver $resolver,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $credentials = $this->resolver->resolve('stripe');

        if (! $credentials->webhookSecret) {
            throw new AccessDeniedHttpException('Webhook secret is not configured.');
        }

        try {
            Webhook::constructEvent(
                $request->getContent(),
                $request->header('Stripe-Signature', ''),
                $credentials->webhookSecret,
            );
        } catch (SignatureVerificationException) {
            throw new AccessDeniedHttpException('Invalid webhook signature.');
        }

        return $next($request);
    }
}
