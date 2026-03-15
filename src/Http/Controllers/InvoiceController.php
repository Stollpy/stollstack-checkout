<?php

declare(strict_types=1);

namespace StollStack\Feature\Checkout\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use StollStack\Feature\Checkout\Contracts\HasBilling;
use StollStack\Feature\Checkout\Dto\InvoiceDto;
use Symfony\Component\HttpFoundation\Response;

class InvoiceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var HasBilling $billable */
        $billable = $request->user();

        $invoices = $billable->invoices()->map(fn ($invoice) => new InvoiceDto(
            id: $invoice->id,
            number: $invoice->number,
            amount: $invoice->rawTotal(),
            currency: $invoice->currency,
            date: $invoice->date()->toDateTimeString(),
            pdf_url: $invoice->invoicePdfUrl(),
            status: $invoice->status,
        ));

        return response()->json($invoices);
    }

    public function download(Request $request, string $invoice): Response
    {
        /** @var HasBilling $billable */
        $billable = $request->user();

        return $billable->downloadInvoice($invoice, [
            'vendor' => config('app.name'),
        ]);
    }
}
