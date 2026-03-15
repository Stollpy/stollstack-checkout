<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use StollStack\Feature\Checkout\Actions\Billing\CreateBillingPortalSessionAction;
use StollStack\Feature\Checkout\Contracts\HasBilling;

class BillingPortalController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var HasBilling $billable */
        $billable = $request->user();

        return response()->json([
            'has_payment_method' => $billable->hasDefaultPaymentMethod(),
            'on_trial' => $billable->onTrial(),
        ]);
    }

    public function redirect(Request $request, CreateBillingPortalSessionAction $action): RedirectResponse|JsonResponse
    {
        /** @var HasBilling $billable */
        $billable = $request->user();

        $url = $action->execute($billable, $request->input('return_url'));

        if ($request->expectsJson()) {
            return response()->json(['url' => $url]);
        }

        return redirect()->away($url);
    }
}
