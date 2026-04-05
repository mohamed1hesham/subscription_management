<?php

use App\Modules\Subscriptions\Http\Controllers\SubscriptionController;
use Illuminate\Support\Facades\Route;

Route::get('users/{user}/subscriptions', [SubscriptionController::class, 'index']);
Route::post('users/{user}/subscriptions', [SubscriptionController::class, 'store']);

Route::get('subscriptions/{subscription}', [SubscriptionController::class, 'show']);
Route::post('subscriptions/{subscription}/cancel', [SubscriptionController::class, 'cancel']);
Route::post('subscriptions/{subscription}/payments/success', [SubscriptionController::class, 'paymentSuccess']);
Route::post('subscriptions/{subscription}/payments/failure', [SubscriptionController::class, 'paymentFailure']);
