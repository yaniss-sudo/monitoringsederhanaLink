<?php

use App\Http\Controllers\PaymentWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/payment/webhook', [PaymentWebhookController::class, 'handle']);
