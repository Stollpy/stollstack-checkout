<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use StollStack\Feature\Checkout\CheckoutFeature;
use StollStack\Feature\Checkout\Http\Controllers\BillingPortalController;
use StollStack\Feature\Checkout\Http\Controllers\CheckoutController;
use StollStack\Feature\Checkout\Http\Controllers\InvoiceController;
use StollStack\Feature\Checkout\Http\Controllers\SubscriptionController;

Route::middleware(CheckoutFeature::getMiddleware())->group(function () {
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/checkout/success', [CheckoutController::class, 'success'])->name('checkout.success');
    Route::get('/checkout/cancel', [CheckoutController::class, 'cancel'])->name('checkout.cancel');

    Route::get('/billing', [BillingPortalController::class, 'index'])->name('billing.index');
    Route::post('/billing/portal', [BillingPortalController::class, 'redirect'])->name('billing.portal');

    Route::get('/billing/invoices', [InvoiceController::class, 'index'])->name('billing.invoices.index');
    Route::get('/billing/invoices/{invoice}', [InvoiceController::class, 'download'])->name('billing.invoices.download');

    Route::post('/subscriptions', [SubscriptionController::class, 'store'])->name('subscriptions.store');
    Route::put('/subscriptions/{name}/swap', [SubscriptionController::class, 'swap'])->name('subscriptions.swap');
    Route::delete('/subscriptions/{name}', [SubscriptionController::class, 'cancel'])->name('subscriptions.cancel');
    Route::post('/subscriptions/{name}/resume', [SubscriptionController::class, 'resume'])->name('subscriptions.resume');
});
