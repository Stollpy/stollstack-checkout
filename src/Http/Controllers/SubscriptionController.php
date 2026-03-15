<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use StollStack\Feature\Checkout\Actions\Subscription\CancelSubscriptionAction;
use StollStack\Feature\Checkout\Actions\Subscription\CreateSubscriptionAction;
use StollStack\Feature\Checkout\Actions\Subscription\ResumeSubscriptionAction;
use StollStack\Feature\Checkout\Actions\Subscription\SwapSubscriptionAction;
use StollStack\Feature\Checkout\Contracts\HasBilling;

class SubscriptionController extends Controller
{
    public function store(Request $request, CreateSubscriptionAction $action): JsonResponse
    {
        $request->validate([
            'plan_id' => ['required', 'integer'],
            'currency' => ['sometimes', 'string', 'size:3'],
        ]);

        $planModel = config('stollstack-checkout.models.subscription');
        $plan = $planModel::findOrFail($request->input('plan_id'));

        /** @var HasBilling $billable */
        $billable = $request->user();

        $dto = $action->execute($billable, $plan, [
            'currency' => $request->input('currency'),
        ]);

        return response()->json($dto);
    }

    public function swap(Request $request, string $name, SwapSubscriptionAction $action): JsonResponse
    {
        $request->validate([
            'plan_id' => ['required', 'integer'],
        ]);

        $planModel = config('stollstack-checkout.models.subscription');
        $newPlan = $planModel::findOrFail($request->input('plan_id'));

        /** @var HasBilling $billable */
        $billable = $request->user();

        $currentPriceId = $billable->subscription($name)?->stripe_price;
        $priceModel = config('stollstack-checkout.models.price');
        $currentPrice = $priceModel::where('provider_price_id', $currentPriceId)->first();
        $oldPlan = $currentPrice ? $planModel::find($currentPrice->priceable_id) : $newPlan;

        $action->execute($billable, $name, $oldPlan, $newPlan);

        return response()->json(['status' => 'swapped']);
    }

    public function cancel(Request $request, string $name, CancelSubscriptionAction $action): JsonResponse
    {
        /** @var HasBilling $billable */
        $billable = $request->user();

        $action->execute($billable, $name);

        return response()->json(['status' => 'cancelled']);
    }

    public function resume(Request $request, string $name, ResumeSubscriptionAction $action): JsonResponse
    {
        /** @var HasBilling $billable */
        $billable = $request->user();

        $action->execute($billable, $name);

        return response()->json(['status' => 'resumed']);
    }
}
