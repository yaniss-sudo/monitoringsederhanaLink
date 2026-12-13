<?php

namespace App\Http\Controllers;

use App\Models\CashierStock;
use App\Models\Order;
use App\Models\User;
use App\Services\Notifier;
use App\Services\WidsClient;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PaymentWebhookController extends Controller
{
    public function handle(Request $request, WidsClient $wids, Notifier $notifier)
    {
        $trxId     = (string) $request->input('trx_id');
        $orderCode = strtoupper((string) $request->input('order_code'));
        $amount    = (int) $request->input('amount');
        $status    = (string) $request->input('status');
        $signature = (string) $request->input('signature');

        $order = Order::where('code', $orderCode)->first();
        if (!$order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        $expectedSignature = hash_hmac(
            'sha256',
            "{$trxId}|{$order->code}|{$amount}|{$status}",
            env('GATEWAY_WEBHOOK_SECRET')
        );

        if (!hash_equals($expectedSignature, $signature)) {
            return response()->json(['message' => 'Invalid webhook signature'], 403);
        }

        if ($status !== 'SETTLED') {
            return response()->json(['message' => 'Ignored status']);
        }

        $changed = Order::whereKey($order->id)
            ->where('status', Order::PENDING)
            ->update([
                'status'  => Order::PAID,
                'paid_at' => now(),
            ]);

        if (!$changed) {
            return response()->json([
                'message'      => 'Already processed',
                'voucher_code' => $order->voucher_code,
            ]);
        }

        $order->refresh();

        try {
            $voucherCode = $wids->issueVoucher($order->code, $order->duration_minutes, $order->node_code);

            $order->update([
                'voucher_code'  => $voucherCode,
                'voucher_error' => null,
            ]);

            $nodeCashier = User::where('role', User::ROLE_CASHIER)
                ->where('status', User::STATUS_ACTIVE)
                ->where('node_code', $order->node_code)
                ->first();

            if ($nodeCashier && $order->package_id) {
                CashierStock::where('user_id', $nodeCashier->id)
                    ->where('package_id', $order->package_id)
                    ->where('remaining_qty', '>', 0)
                    ->decrement('remaining_qty', 1);
            }

            $wids->sendInvoice([
                'invoice_code'   => $order->code,
                'type'           => 'retail',
                'node_code'      => $order->node_code,
                'node_name'      => $order->node_name,
                'cashier_name'   => $nodeCashier?->name,
                'cashier_email'  => $nodeCashier?->email,
                'customer_name'  => $order->customer_name,
                'description'    => "{$order->package_name} (Voucher: {$voucherCode})",
                'voucher_qty'    => 1,
                'amount'         => (int) $order->price,
                'payment_method' => 'gateway',
                'issued_at'      => now()->toIso8601String(),
            ]);
        } catch (\Throwable $e) {
            $order->update(['voucher_error' => Str::limit($e->getMessage(), 250)]);

            return response()->json([
                'message' => 'Paid, but voucher issue failed: ' . $e->getMessage(),
            ], 500);
        }

        try {
            $notifier->send(sprintf(
                "Pembayaran Otomatis Lunas (%s)\nLokasi: %s\nPaket: %s\nPelanggan: %s\nVoucher Terbit: %s",
                $order->code, $order->node_name ?? '-', $order->package_name, $order->customer_name, $voucherCode
            ));
        } catch (\Throwable $e) {
        }

        return response()->json([
            'message'      => 'Paid and voucher issued',
            'voucher_code' => $voucherCode,
        ]);
    }
}
