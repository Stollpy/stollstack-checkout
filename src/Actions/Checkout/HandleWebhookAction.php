<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Actions\Checkout;

use Illuminate\Http\Request;
use StollStack\Feature\Checkout\Events\PaymentFailed;
use StollStack\Feature\Checkout\Events\PaymentSucceeded;
use StollStack\Feature\Checkout\Events\SubscriptionCanceled;
use StollStack\Feature\Checkout\Events\SubscriptionCreated;
use Symfony\Component\HttpFoundation\Response;

class HandleWebhookAction
{
    public function execute(Request $request): Response
    {
        $payload = $request->all();
        $type = $payload['type'] ?? null;

        match ($type) {
            'payment_intent.succeeded' => $this->handlePaymentSucceeded($payload),
            'payment_intent.payment_failed' => $this->handlePaymentFailed($payload),
            'customer.subscription.created' => $this->handleSubscriptionCreated($payload),
            'customer.subscription.deleted' => $this->handleSubscriptionDeleted($payload),
            default => null,
        };

        return response()->json(['received' => true]);
    }

    protected function handlePaymentSucceeded(array $payload): void
    {
        $paymentIntentId = $payload['data']['object']['id'] ?? null;

        if (! $paymentIntentId) {
            return;
        }

        $orderModel = config('stollstack-checkout.models.order');
        $order = $orderModel::where('provider_session_id', $paymentIntentId)
            ->where('status', 'pending')
            ->first();

        if (! $order) {
            return;
        }

        $order->update([
            'status' => 'completed',
            'provider_payment_id' => $paymentIntentId,
        ]);

        $billable = $order->billable ?? $order->guestCustomer;

        PaymentSucceeded::dispatch($order, $billable);
    }

    protected function handlePaymentFailed(array $payload): void
    {
        $paymentIntentId = $payload['data']['object']['id'] ?? null;

        if (! $paymentIntentId) {
            return;
        }

        $orderModel = config('stollstack-checkout.models.order');
        $order = $orderModel::where('provider_session_id', $paymentIntentId)->first();

        if (! $order) {
            return;
        }

        $order->update(['status' => 'failed']);

        $billable = $order->billable ?? $order->guestCustomer;
        $reason = $payload['data']['object']['last_payment_error']['message'] ?? 'Unknown error';

        PaymentFailed::dispatch($order, $billable, $reason);
    }

    protected function handleSubscriptionCreated(array $payload): void
    {
        // Handled by Cashier's own webhook controller
    }

    protected function handleSubscriptionDeleted(array $payload): void
    {
        // Handled by Cashier's own webhook controller
    }
}
