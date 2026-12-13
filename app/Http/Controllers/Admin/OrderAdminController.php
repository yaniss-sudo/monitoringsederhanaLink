<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CashierStock;
use App\Models\Order;
use App\Models\Package;
use App\Models\User;
use App\Services\WidsClient;
use App\Support\Format;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OrderAdminController extends Controller
{
    public function index(Request $request, WidsClient $wids)
    {
        $user   = $request->user();
        $filter = $request->query('status', 'pending');

        $baseQuery = Order::query()
            ->when($user->isCashier(), fn ($q) => $q->where('node_code', $user->node_code));

        $orders = (clone $baseQuery)
            ->with('processor')
            ->when(
                in_array($filter, [Order::PENDING, Order::PAID, Order::REJECTED], true),
                fn ($q) => $q->where('status', $filter)
            )
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $myStocks = $user->isCashier()
            ? $user->stocks()->pluck('remaining_qty', 'package_id')
            : collect();

        return view('admin.orders', [
            'orders'   => $orders,
            'filter'   => $filter,
            'pending'  => (clone $baseQuery)->where('status', Order::PENDING)->count(),
            'packages' => Package::where('is_active', true)->get(),
            'nodes'    => $user->isAdmin() ? $wids->getNodes() : [],
            'myStocks' => $myStocks,
        ]);
    }

    /** Kasir / Admin input pembelian tunai langsung di tempat (walk-in). */
    public function storeWalkIn(Request $request, WidsClient $wids)
    {
        $user = $request->user();

        $data = $request->validate([
            'package_id'     => ['required', 'exists:packages,id'],
            'customer_name'  => ['required', 'string', 'min:2', 'max:80'],
            'customer_phone' => ['nullable', 'string', 'max:25'],
            'node_code'      => [$user->isAdmin() ? 'required' : 'nullable', 'string'],
        ]);

        $package = Package::findOrFail($data['package_id']);

        if ($user->isCashier()) {
            abort_unless((bool) $user->node_code, 403, 'Akun kasir belum memiliki penempatan Node.');

            // Cek apakah kasir memiliki stok kuota untuk paket ini
            if ($user->stockForPackage($package->id) < 1) {
                return back()->with('error', "Stok kuota {$package->name} Anda habis (0). Ajukan request stok ke Admin Pengelola terlebih dahulu.");
            }

            $nodeCode = $user->node_code;
            $nodeName = $user->node_name ?? $nodeCode;
        } else {
            $nodes = collect($wids->getNodes())->keyBy('code');
            abort_unless($nodes->has($data['node_code']), 422, 'Node tidak valid.');
            $nodeCode = $data['node_code'];
            $nodeName = $nodes->get($nodeCode)['name'] ?? $nodeCode;
        }

        $phone = $data['customer_phone'] ? (Format::phone($data['customer_phone']) ?? '-') : '-';

        $order = Order::create([
            'code'             => Order::newCode(),
            'package_id'       => $package->id,
            'package_name'     => $package->name,
            'duration_minutes' => $package->duration_minutes,
            'price'            => $package->price,
            'node_code'        => $nodeCode,
            'node_name'        => $nodeName,
            'customer_name'    => trim($data['customer_name']),
            'customer_phone'   => $phone,
            'status'           => Order::PAID,
            'processed_by'     => $user->id,
            'paid_at'          => now(),
        ]);

        return $this->issue($order, $wids, 'cash');
    }

    /** Admin/Kasir sudah mengecek pembayaran -> tandai lunas, potong stok kasir, & terbitkan voucher di WIDS. */
    public function confirm(Request $request, Order $order, WidsClient $wids)
    {
        $this->authorizeOrderNode($request, $order);

        $user = $request->user();
        if ($user->isCashier() && $order->package_id && $user->stockForPackage($order->package_id) < 1) {
            return back()->with('error', "Stok kuota {$order->package_name} Anda habis (0). Ajukan request stok terlebih dahulu sebelum menyetujui pesanan ini.");
        }

        $changed = Order::whereKey($order->id)->where('status', Order::PENDING)
            ->update([
                'status'       => Order::PAID,
                'paid_at'      => now(),
                'processed_by' => $user->id,
            ]);

        if (!$changed) {
            return back()->with('error', 'Pesanan ini sudah diproses.');
        }

        return $this->issue($order->refresh(), $wids, 'transfer');
    }

    public function reject(Request $request, Order $order)
    {
        $this->authorizeOrderNode($request, $order);

        $changed = Order::whereKey($order->id)->where('status', Order::PENDING)
            ->update([
                'status'       => Order::REJECTED,
                'processed_by' => $request->user()->id,
            ]);

        return back()->with(
            $changed ? 'success' : 'error',
            $changed ? "Pesanan {$order->code} ditolak." : 'Pesanan ini sudah diproses.'
        );
    }

    public function retry(Request $request, Order $order, WidsClient $wids)
    {
        $this->authorizeOrderNode($request, $order);

        if ($order->status !== Order::PAID || $order->voucher_code) {
            return back()->with('error', 'Pesanan ini tidak perlu diterbitkan ulang.');
        }

        return $this->issue($order, $wids, 'transfer');
    }

    private function authorizeOrderNode(Request $request, Order $order): void
    {
        $user = $request->user();
        if ($user->isCashier() && $order->node_code !== $user->node_code) {
            abort(403, 'Anda hanya dapat memproses pesanan untuk Node Anda sendiri.');
        }
    }

    private function issue(Order $order, WidsClient $wids, string $method = 'transfer')
    {
        try {
            $code = $wids->issueVoucher($order->code, $order->duration_minutes, $order->node_code);
            $order->update(['voucher_code' => $code, 'voucher_error' => null]);

            // Potong 1 kuota stok milik kasir pemegang Node terkait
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

            // Kirim salinan Nota Ritel ke WIDS Master (Port 8000)
            $wids->sendInvoice([
                'invoice_code'   => $order->code,
                'type'           => 'retail',
                'node_code'      => $order->node_code,
                'node_name'      => $order->node_name,
                'cashier_name'   => $nodeCashier?->name ?? $order->processor?->name,
                'cashier_email'  => $nodeCashier?->email ?? $order->processor?->email,
                'customer_name'  => $order->customer_name,
                'description'    => "{$order->package_name} (Voucher: {$code})",
                'voucher_qty'    => 1,
                'amount'         => (int) $order->price,
                'payment_method' => $method,
                'proof_url'      => $order->proof_path ? asset('storage/' . $order->proof_path) : null,
                'issued_at'      => now()->toIso8601String(),
            ]);

            return back()->with('success', "Voucher {$code} terbit untuk pesanan {$order->code} ({$order->node_name}).");
        } catch (\Throwable $e) {
            $order->update(['voucher_error' => Str::limit($e->getMessage(), 250)]);

            return back()->with(
                'error',
                'Pembayaran dicatat, tetapi voucher belum terbit: ' . $e->getMessage() . ' Gunakan tombol "Terbitkan ulang".'
            );
        }
    }
}
