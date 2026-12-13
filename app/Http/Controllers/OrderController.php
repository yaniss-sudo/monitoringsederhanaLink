<?php

namespace App\Http\Controllers;

use App\Models\CashierStock;
use App\Models\Order;
use App\Models\Package;
use App\Models\User;
use App\Services\Notifier;
use App\Services\WidsClient;
use App\Support\Format;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class OrderController extends Controller
{
    public function create(Request $request, Package $package, WidsClient $wids)
    {
        abort_unless($package->is_active, 404);

        $stockByNode = $this->getStockMapForPackage($package->id);

        $nodes = collect($wids->getNodes())->map(function (array $node) use ($stockByNode) {
            $node['stock'] = (int) ($stockByNode[$node['code']] ?? 0);
            return $node;
        })->all();

        return view('order.create', [
            'package'      => $package,
            'nodes'        => $nodes,
            'selectedNode' => $request->query('node'),
        ]);
    }

    public function store(Request $request, Package $package, WidsClient $wids, Notifier $notifier)
    {
        abort_unless($package->is_active, 404);

        $nodes = collect($wids->getNodes())->keyBy('code');

        $data = $request->validate([
            'customer_name'  => ['required', 'string', 'min:2', 'max:80'],
            'customer_phone' => ['required', 'string', 'max:25'],
            'node_code'      => ['required', 'string', 'in:' . $nodes->keys()->implode(',')],
        ], [
            'customer_name.required'  => 'Nama wajib diisi.',
            'customer_name.min'       => 'Nama terlalu pendek.',
            'customer_phone.required' => 'Nomor WhatsApp wajib diisi.',
            'node_code.required'      => 'Lokasi WiFi (Node) wajib dipilih.',
            'node_code.in'            => 'Lokasi WiFi yang dipilih tidak valid atau sedang tidak aktif.',
        ]);

        // Cek ketersediaan stok kuota voucher pada Node yang dipilih pelanggan
        $stockByNode    = $this->getStockMapForPackage($package->id);
        $availableStock = (int) ($stockByNode[$data['node_code']] ?? 0);

        if ($availableStock < 1) {
            return back()->withInput()->withErrors([
                'node_code' => 'Maaf, stok voucher paket ini sedang habis di lokasi WiFi yang dipilih. Silakan pilih lokasi lain atau tunggu mitra mengisi ulang stok.',
            ]);
        }

        $phone = Format::phone($data['customer_phone']);
        if ($phone === null) {
            return back()->withInput()->withErrors([
                'customer_phone' => 'Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.',
            ]);
        }

        $pending = Order::where('customer_phone', $phone)->where('status', Order::PENDING)->count();
        if ($pending >= (int) config('shop.max_pending_per_phone', 3)) {
            return back()->withInput()->withErrors([
                'customer_phone' => 'Masih ada pesanan yang menunggu pembayaran untuk nomor ini. Selesaikan atau hubungi admin.',
            ]);
        }

        $selectedNode = $nodes->get($data['node_code']);

        $order = Order::create([
            'code'             => Order::newCode(),
            'package_id'       => $package->id,
            'package_name'     => $package->name,
            'duration_minutes' => $package->duration_minutes,
            'price'            => $package->price,
            'node_code'        => $data['node_code'],
            'node_name'        => $selectedNode['name'] ?? $data['node_code'],
            'customer_name'    => trim($data['customer_name']),
            'customer_phone'   => $phone,
            'status'           => Order::PENDING,
        ]);

        // Daftarkan tagihan ke Payment Gateway Simulator (Port 8090 via localhost)
        try {
            $gwRes = Http::withToken(env('GATEWAY_API_KEY'))
                ->timeout(5)
                ->post(rtrim(env('PAYMENT_GATEWAY_URL'), '/') . '/api/transactions', [
                    'order_code'    => $order->code,
                    'amount'        => (int) $order->price,
                    'customer_name' => $order->customer_name,
                    'package_name'  => $order->package_name,
                    'callback_url'  => 'http://127.0.0.1:8080/api/payment/webhook',
                ]);

            if ($gwRes->successful()) {
                $order->update([
                    'gateway_trx_id'  => $gwRes->json('trx_id'),
                    'gateway_pay_url' => $gwRes->json('simulator_url'),
                ]);
            }
        } catch (\Throwable $e) {
            // Jika gateway sedang mati, order tetap dibuat & bisa fallback ke upload bukti manual
        }

        $notifier->send(sprintf(
            "Pesanan baru %s\nLokasi: %s (%s)\nPaket: %s (%s)\nNama: %s\nWA: %s",
            $order->code, $order->node_name, $order->node_code, $order->package_name, $order->priceLabel(), $order->customer_name, $order->customer_phone
        ));

        return redirect()->route('order.show', $order->code);
    }

    public function show(string $code)
    {
        $order = Order::where('code', strtoupper($code))->firstOrFail();

        return view('order.show', ['order' => $order]);
    }

    public function statusJson(string $code)
    {
        $order = Order::where('code', strtoupper($code))->firstOrFail();

        return response()->json([
            'status'       => $order->status,
            'voucher_code' => $order->voucher_code,
        ]);
    }

    public function payViaGateway(string $code)
    {
        $order = Order::where('code', strtoupper($code))->firstOrFail();

        if ($order->status !== Order::PENDING) {
            return back();
        }

        if (!$order->gateway_trx_id) {
            return back()->with('error', 'Transaksi payment gateway tidak ditemukan untuk pesanan ini.');
        }

        try {
            $res = Http::withToken(env('GATEWAY_API_KEY'))
                ->timeout(10)
                ->post(rtrim(env('PAYMENT_GATEWAY_URL'), '/') . "/api/transactions/{$order->gateway_trx_id}/confirm");

            if ($res->successful()) {
                return back()->with('success', 'Pembayaran berhasil diverifikasi! Kode voucher sudah aktif.');
            }

            return back()->with('error', 'Gagal memverifikasi pembayaran (' . $res->status() . ').');
        } catch (\Throwable $e) {
            return back()->with('error', 'Server Payment Gateway internal tidak dapat dihubungi.');
        }
    }

    public function uploadProof(Request $request, string $code, Notifier $notifier)
    {
        $order = Order::where('code', strtoupper($code))->firstOrFail();

        if ($order->status !== Order::PENDING) {
            return back()->with('error', 'Pesanan ini sudah diproses dan tidak memerlukan bukti bayar.');
        }

        $request->validate([
            'proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'proof.required' => 'Pilih foto bukti transfer terlebih dahulu.',
            'proof.image'    => 'File harus berupa gambar (JPG, PNG, atau WebP).',
            'proof.mimes'    => 'Format gambar yang didukung: JPG, PNG, atau WebP.',
            'proof.max'      => 'Ukuran foto maksimal 4 MB.',
        ]);

        if ($order->proof_path && Storage::disk('public')->exists($order->proof_path)) {
            Storage::disk('public')->delete($order->proof_path);
        }

        $file = $request->file('proof');
        $order->proof_path = $file->store('proofs', 'public');
        $order->proof_uploaded_at = now();
        $order->save();

        if ($order->gateway_trx_id) {
            try {
                $gwRes = Http::withToken(env('GATEWAY_API_KEY'))
                    ->timeout(15)
                    ->attach(
                        'proof',
                        file_get_contents($file->getRealPath()),
                        $file->getClientOriginalName()
                    )
                    ->post(rtrim(env('PAYMENT_GATEWAY_URL'), '/') . "/api/transactions/{$order->gateway_trx_id}/submit-proof");

                if ($gwRes->successful()) {
                    return back()->with('success', $gwRes->json('message', 'Bukti pembayaran terverifikasi! Kode voucher sudah aktif.'));
                }

                if ($gwRes->status() === 422) {
                    return back()->with('error', $gwRes->json('message', 'Bukti pembayaran ditolak oleh sistem verifikasi otomatis.'));
                }
            } catch (\Throwable $e) {
                // Fallback ke notifikasi admin manual jika server gateway 8090 tidak merespons
            }
        }

        $notifier->send(sprintf(
            "Bukti bayar diunggah untuk %s\nLokasi: %s\nPaket: %s (%s)\nNama: %s\nCek foto bukti di panel admin.",
            $order->code, $order->node_name ?? '-', $order->package_name, $order->priceLabel(), $order->customer_name
        ));

        return back()->with('success', 'Bukti transfer berhasil diunggah. Menunggu konfirmasi admin.');
    }

    /**
     * Mengembalikan peta [node_code => sisa_stok_voucher] berdasarkan kasir aktif yang bertugas di node tersebut.
     *
     * @return array<string, int>
     */
    private function getStockMapForPackage(int $packageId): array
    {
        $cashierNodeMap = User::where('role', User::ROLE_CASHIER)
            ->where('status', User::STATUS_ACTIVE)
            ->whereNotNull('node_code')
            ->pluck('node_code', 'id'); // [user_id => node_code]

        if ($cashierNodeMap->isEmpty()) {
            return [];
        }

        $stocks = CashierStock::whereIn('user_id', $cashierNodeMap->keys())
            ->where('package_id', $packageId)
            ->pluck('remaining_qty', 'user_id'); // [user_id => remaining_qty]

        $result = [];
        foreach ($cashierNodeMap as $userId => $nodeCode) {
            $result[$nodeCode] = (int) ($stocks[$userId] ?? 0);
        }

        return $result;
    }
}
