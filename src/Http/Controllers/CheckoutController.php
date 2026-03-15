<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use StollStack\Feature\Checkout\Actions\Checkout\CreateCheckoutSessionAction;
use StollStack\Feature\Checkout\Contracts\HasBilling;

class CheckoutController extends Controller
{
    public function store(Request $request, CreateCheckoutSessionAction $action): JsonResponse
    {
        $request->validate([
            'purchasable_type' => ['required', 'string'],
            'purchasable_id' => ['required', 'integer'],
            'currency' => ['sometimes', 'string', 'size:3'],
        ]);

        $purchasableClass = $request->input('purchasable_type');
        $purchasable = $purchasableClass::findOrFail($request->input('purchasable_id'));

        /** @var HasBilling $billable */
        $billable = $request->user();

        $session = $action->execute($billable, $purchasable, [
            'currency' => $request->input('currency'),
        ]);

        return response()->json($session);
    }

    public function success(Request $request): JsonResponse
    {
        return response()->json(['status' => 'success']);
    }

    public function cancel(Request $request): JsonResponse
    {
        return response()->json(['status' => 'cancelled']);
    }
}
