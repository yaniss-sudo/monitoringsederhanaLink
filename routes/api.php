<?php

use App\Http\Controllers\PaymentWebhookController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/payment/webhook', [PaymentWebhookController::class, 'handle']);

// Terima update status persetujuan / penolakan kasir dari WIDS Master
Route::post('/wids/cashiers/status', function (Request $request) {
    $key   = (string) config('shop.wids.key');
    $given = (string) ($request->bearerToken() ?: $request->header('X-Shop-Key'));

    if ($key === '' || !hash_equals($key, $given)) {
        return response()->json(['message' => 'Unauthorized'], 401);
    }

    $data = $request->validate([
        'email'   => ['required', 'email'],
        'status'  => ['required', 'in:pending,active,rejected'],
        'node_id' => ['nullable', 'integer'],
    ]);

    $cashier = User::where('email', strtolower(trim($data['email'])))
        ->where('role', User::ROLE_CASHIER)
        ->first();

    if ($cashier) {
        $cashier->update([
            'status'    => $data['status'],
            'node_code' => $data['node_id'] ? (string) $data['node_id'] : null,
        ]);
    }

    return response()->json(['ok' => true]);
});
