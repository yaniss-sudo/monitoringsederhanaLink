<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\WidsClient;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OrderAdminController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->query('status', 'pending');

        $orders = Order::query()
            ->when(in_array($filter, [Order::PENDING, Order::PAID, Order::REJECTED], true),
                fn ($q) => $q->where('status', $filter))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.orders', [
            'orders'  => $orders,
            'filter'  => $filter,
            'pending' => Order::where('status', Order::PENDING)->count(),
        ]);
    }

    /** Admin sudah mengecek pembayaran -> tandai lunas dan terbitkan voucher di WIDS. */
    public function confirm(Order $order, WidsClient $wids)
    {
        // Atomik: hanya satu permintaan yang berhasil mengubah pending -> paid (cegah klik ganda).
        $changed = Order::whereKey($order->id)->where('status', Order::PENDING)
            ->update(['status' => Order::PAID, 'paid_at' => now()]);

        if (!$changed) {
            return back()->with('error', 'Pesanan ini sudah diproses.');
        }

        return $this->issue($order->refresh(), $wids);
    }

    public function reject(Order $order)
    {
        $changed = Order::whereKey($order->id)->where('status', Order::PENDING)
            ->update(['status' => Order::REJECTED]);

        return back()->with($changed ? 'success' : 'error',
            $changed ? "Pesanan {$order->code} ditolak." : 'Pesanan ini sudah diproses.');
    }

    /** Pembayaran sudah dicatat tetapi voucher gagal terbit (mis. WIDS sedang mati). */
    public function retry(Order $order, WidsClient $wids)
    {
        if ($order->status !== Order::PAID || $order->voucher_code) {
            return back()->with('error', 'Pesanan ini tidak perlu diterbitkan ulang.');
        }

        return $this->issue($order, $wids);
    }

    private function issue(Order $order, WidsClient $wids)
    {
        try {
            $code = $wids->issueVoucher($order->code, $order->duration_minutes);
            $order->update(['voucher_code' => $code, 'voucher_error' => null]);

            return back()->with('success', "Voucher {$code} terbit untuk pesanan {$order->code}.");
        } catch (\Throwable $e) {
            $order->update(['voucher_error' => Str::limit($e->getMessage(), 250)]);

            return back()->with('error',
                'Pembayaran dicatat, tetapi voucher belum terbit: ' . $e->getMessage() . ' Gunakan tombol "Terbitkan ulang".');
        }
    }
}
