<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use StollStack\Feature\Checkout\Actions\Checkout\HandleWebhookAction;
use Symfony\Component\HttpFoundation\Response;

class WebhookController extends Controller
{
    public function handle(Request $request, HandleWebhookAction $action): Response
    {
        return $action->execute($request);
    }
}
