<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use StollStack\Feature\Checkout\Http\Controllers\BillingPortalController;
use StollStack\Feature\Checkout\Http\Controllers\CheckoutController;
use StollStack\Feature\Checkout\Http\Controllers\InvoiceController;
use StollStack\Feature\Checkout\Http\Controllers\SubscriptionController;

Route::post('/checkout', [CheckoutController::class, 'store'])->name('api.checkout.store');
Route::get('/checkout/success', [CheckoutController::class, 'success'])->name('api.checkout.success');
Route::get('/checkout/cancel', [CheckoutController::class, 'cancel'])->name('api.checkout.cancel');

Route::get('/billing', [BillingPortalController::class, 'index'])->name('api.billing.index');
Route::post('/billing/portal', [BillingPortalController::class, 'redirect'])->name('api.billing.portal');

Route::get('/billing/invoices', [InvoiceController::class, 'index'])->name('api.billing.invoices.index');

Route::post('/subscriptions', [SubscriptionController::class, 'store'])->name('api.subscriptions.store');
Route::put('/subscriptions/{name}/swap', [SubscriptionController::class, 'swap'])->name('api.subscriptions.swap');
Route::delete('/subscriptions/{name}', [SubscriptionController::class, 'cancel'])->name('api.subscriptions.cancel');
Route::post('/subscriptions/{name}/resume', [SubscriptionController::class, 'resume'])->name('api.subscriptions.resume');
