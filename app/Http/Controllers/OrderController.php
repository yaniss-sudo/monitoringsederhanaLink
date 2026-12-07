<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Package;
use App\Services\Notifier;
use App\Support\Format;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class OrderController extends Controller
{
    public function create(Package $package)
    {
        abort_unless($package->is_active, 404);

        return view('order.create', ['package' => $package]);
    }

    public function store(Request $request, Package $package, Notifier $notifier)
    {
        abort_unless($package->is_active, 404);

        $data = $request->validate([
            'customer_name'  => ['required', 'string', 'min:2', 'max:80'],
            'customer_phone' => ['required', 'string', 'max:25'],
        ], [
            'customer_name.required'  => 'Nama wajib diisi.',
            'customer_name.min'       => 'Nama terlalu pendek.',
            'customer_phone.required' => 'Nomor WhatsApp wajib diisi.',
        ]);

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

        $order = Order::create([
            'code'             => Order::newCode(),
            'package_id'       => $package->id,
            'package_name'     => $package->name,
            'duration_minutes' => $package->duration_minutes,
            'price'            => $package->price,
            'customer_name'    => trim($data['customer_name']),
            'customer_phone'   => $phone,
            'status'           => Order::PENDING,
        ]);

        $notifier->send(sprintf(
            "Pesanan baru %s\nPaket: %s (%s)\nNama: %s\nWA: %s",
            $order->code, $order->package_name, $order->priceLabel(), $order->customer_name, $order->customer_phone
        ));

        return redirect()->route('order.show', $order->code);
    }

    public function show(string $code)
    {
        $order = Order::where('code', strtoupper($code))->firstOrFail();

        return view('order.show', ['order' => $order]);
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

        $order->proof_path = $request->file('proof')->store('proofs', 'public');
        $order->proof_uploaded_at = now();
        $order->save();

        $notifier->send(sprintf(
            "Bukti bayar diunggah untuk %s\nPaket: %s (%s)\nNama: %s\nCek foto bukti di panel admin.",
            $order->code, $order->package_name, $order->priceLabel(), $order->customer_name
        ));

        return back()->with('success', 'Bukti transfer berhasil diunggah. Menunggu konfirmasi admin.');
    }
}
