<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CashierStock;
use App\Models\Package;
use App\Models\VoucherRequest;
use App\Services\Notifier;
use App\Services\WidsClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VoucherStockController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $requests = VoucherRequest::with(['cashier', 'package', 'approver'])
            ->when($user->isCashier(), fn ($q) => $q->where('user_id', $user->id))
            ->orderByRaw("CASE status WHEN 'pending' THEN 1 WHEN 'approved' THEN 2 ELSE 3 END")
            ->latest('id')
            ->paginate(20);

        $packages = Package::where('is_active', true)->orderBy('sort_order')->get();
        $myStocks = $user->isCashier()
            ? $user->stocks()->with('package')->get()->keyBy('package_id')
            : collect();

        return view('admin.voucher-requests', compact('requests', 'packages', 'myStocks'));
    }

    /** Kasir mengajukan permintaan kuota voucher + bukti bayar ke Admin Pengelola wids-shop */
    public function store(Request $request, Notifier $notifier)
    {
        $user = $request->user();
        abort_unless($user->isCashier(), 403);

        $data = $request->validate([
            'package_id'    => ['required', 'exists:packages,id'],
            'requested_qty' => ['required', 'integer', 'min:1', 'max:500'],
            'total_paid'    => ['required', 'integer', 'min:0'],
            'proof'         => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'proof.required' => 'Bukti transfer pembayaran ke Admin Pengelola wajib diunggah.',
        ]);

        $package   = Package::findOrFail($data['package_id']);
        $proofPath = $request->file('proof')->store('requests', 'public');

        $vr = VoucherRequest::create([
            'code'          => VoucherRequest::newCode(),
            'user_id'       => $user->id,
            'package_id'    => $package->id,
            'package_name'  => $package->name,
            'unit_price'    => $package->price,
            'requested_qty' => $data['requested_qty'],
            'total_paid'    => $data['total_paid'],
            'proof_path'    => $proofPath,
            'status'        => VoucherRequest::STATUS_PENDING,
        ]);

        $notifier->send("📦 *Request Stok Voucher Baru ({$vr->code})*\nKasir: {$user->name} ({$user->node_name})\nPaket: {$package->name} ({$data['requested_qty']}x)\nDibayar: Rp " . number_format($data['total_paid'], 0, ',', '.'));

        return back()->with('success', "Pengajuan stok {$vr->code} terkirim. Tunggu Admin Pengelola memverifikasi pembayaran dan mengirim kuota voucher.");
    }

    /** Admin Pengelola wids-shop menyetujui request & menetapkan berapa voucher yang diberikan sesuai nominal bayar */
    public function approve(Request $request, VoucherRequest $voucherRequest, WidsClient $wids)
    {
        $admin = $request->user();
        abort_unless($admin->isAdmin(), 403);

        if ($voucherRequest->status !== VoucherRequest::STATUS_PENDING) {
            return back()->with('error', 'Pengajuan ini sudah diproses sebelumnya.');
        }

        $data = $request->validate([
            'approved_qty' => ['required', 'integer', 'min:1', 'max:1000'],
            'total_paid'   => ['required', 'integer', 'min:0'],
            'admin_note'   => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($voucherRequest, $data, $admin) {
            $voucherRequest->update([
                'approved_qty' => $data['approved_qty'],
                'total_paid'   => $data['total_paid'],
                'admin_note'   => $data['admin_note'] ?? null,
                'status'       => VoucherRequest::STATUS_APPROVED,
                'approved_by'  => $admin->id,
                'approved_at'  => now(),
            ]);

            $stock = CashierStock::firstOrCreate(
                [
                    'user_id'    => $voucherRequest->user_id,
                    'package_id' => $voucherRequest->package_id,
                ],
                ['remaining_qty' => 0]
            );

            $stock->increment('remaining_qty', (int) $data['approved_qty']);
        });

        // Kirim salinan Nota Grosir ke WIDS Master (Port 8000)
        $cashier = $voucherRequest->cashier;
        $wids->sendInvoice([
            'invoice_code'   => $voucherRequest->code,
            'type'           => 'wholesale',
            'node_code'      => $cashier?->node_code,
            'node_name'      => $cashier?->node_name,
            'cashier_name'   => $cashier?->name,
            'cashier_email'  => $cashier?->email,
            'customer_name'  => $cashier?->name,
            'description'    => "Kulakan Stok {$voucherRequest->package_name}",
            'voucher_qty'    => (int) $data['approved_qty'],
            'amount'         => (int) $data['total_paid'],
            'payment_method' => 'transfer',
            'proof_url'      => $voucherRequest->proof_path ? asset('storage/' . $voucherRequest->proof_path) : null,
            'issued_at'      => now()->toIso8601String(),
        ]);

        return back()->with('success', "Request {$voucherRequest->code} disetujui! {$data['approved_qty']} kuota {$voucherRequest->package_name} ditambahkan ke stok {$cashier?->name}.");
    }

    public function reject(Request $request, VoucherRequest $voucherRequest)
    {
        abort_unless($request->user()->isAdmin(), 403);

        if ($voucherRequest->status !== VoucherRequest::STATUS_PENDING) {
            return back()->with('error', 'Pengajuan ini sudah diproses.');
        }

        $voucherRequest->update([
            'status'      => VoucherRequest::STATUS_REJECTED,
            'admin_note'  => $request->input('admin_note', 'Pembayaran tidak valid / ditolak.'),
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        return back()->with('success', "Pengajuan stok {$voucherRequest->code} ditolak.");
    }
}
