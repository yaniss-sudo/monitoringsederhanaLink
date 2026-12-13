<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Package;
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

        return view('admin.orders', [
            'orders'   => $orders,
            'filter'   => $filter,
            'pending'  => (clone $baseQuery)->where('status', Order::PENDING)->count(),
            'packages' => Package::where('is_active', true)->get(),
            'nodes'    => $user->isAdmin() ? $wids->getNodes() : [],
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

        return $this->issue($order, $wids);
    }

    /** Admin/Kasir sudah mengecek pembayaran -> tandai lunas dan terbitkan voucher di WIDS. */
    public function confirm(Request $request, Order $order, WidsClient $wids)
    {
        $this->authorizeOrderNode($request, $order);

        $changed = Order::whereKey($order->id)->where('status', Order::PENDING)
            ->update([
                'status'       => Order::PAID,
                'paid_at'      => now(),
                'processed_by' => $request->user()->id,
            ]);

        if (!$changed) {
            return back()->with('error', 'Pesanan ini sudah diproses.');
        }

        return $this->issue($order->refresh(), $wids);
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

    /** Pembayaran sudah dicatat tetapi voucher gagal terbit (mis. WIDS sedang mati). */
    public function retry(Request $request, Order $order, WidsClient $wids)
    {
        $this->authorizeOrderNode($request, $order);

        if ($order->status !== Order::PAID || $order->voucher_code) {
            return back()->with('error', 'Pesanan ini tidak perlu diterbitkan ulang.');
        }

        return $this->issue($order, $wids);
    }

    private function authorizeOrderNode(Request $request, Order $order): void
    {
        $user = $request->user();
        if ($user->isCashier() && $order->node_code !== $user->node_code) {
            abort(403, 'Anda hanya dapat memproses pesanan untuk Node Anda sendiri.');
        }
    }

    private function issue(Order $order, WidsClient $wids)
    {
        try {
            $code = $wids->issueVoucher($order->code, $order->duration_minutes, $order->node_code);
            $order->update(['voucher_code' => $code, 'voucher_error' => null]);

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
