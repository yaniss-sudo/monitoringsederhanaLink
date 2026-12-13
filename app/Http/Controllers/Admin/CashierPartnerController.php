<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\WidsClient;
use Illuminate\Http\Request;

class CashierPartnerController extends Controller
{
    public function index(WidsClient $wids)
    {
        $cashiers = User::where('role', User::ROLE_CASHIER)
            ->with(['stocks.package'])
            ->orderByRaw("CASE status WHEN 'pending' THEN 1 WHEN 'active' THEN 2 ELSE 3 END")
            ->latest('id')
            ->get();

        $nodes = $wids->getNodes();

        // Peta node_code => nama kasir aktif (1 Node = 1 Kasir aktif)
        $assignedMap = User::where('role', User::ROLE_CASHIER)
            ->where('status', User::STATUS_ACTIVE)
            ->whereNotNull('node_code')
            ->pluck('name', 'node_code');

        return view('admin.cashiers', compact('cashiers', 'nodes', 'assignedMap'));
    }

    public function approve(Request $request, User $cashier, WidsClient $wids)
    {
        abort_unless($cashier->isCashier(), 404);

        $nodes = collect($wids->getNodes())->keyBy('code');

        $data = $request->validate([
            'node_code' => ['required', 'string', 'in:' . $nodes->keys()->implode(',')],
        ], [
            'node_code.required' => 'Pilih satu lokasi Node untuk mitra kasir ini.',
            'node_code.in'       => 'Node tidak valid atau sedang nonaktif di WIDS.',
        ]);

        // Pastikan 1 Node hanya dipegang 1 Kasir aktif
        $conflict = User::where('role', User::ROLE_CASHIER)
            ->where('status', User::STATUS_ACTIVE)
            ->where('node_code', $data['node_code'])
            ->where('id', '!=', $cashier->id)
            ->first();

        if ($conflict) {
            return back()->with('error', "Node tersebut sudah dipegang oleh kasir aktif ({$conflict->name}). Nonaktifkan kasir lama atau pilih Node lain.");
        }

        $nodeName = $nodes->get($data['node_code'])['name'] ?? $data['node_code'];

        $cashier->update([
            'status'    => User::STATUS_ACTIVE,
            'node_code' => $data['node_code'],
            'node_name' => $nodeName,
        ]);

        return back()->with('success', "Mitra kasir {$cashier->name} disetujui pada Node {$nodeName}.");
    }

    public function reject(User $cashier)
    {
        abort_unless($cashier->isCashier(), 404);

        $cashier->update([
            'status'    => User::STATUS_REJECTED,
            'node_code' => null,
            'node_name' => null,
        ]);

        return back()->with('success', "Akses kasir {$cashier->name} ditolak / dinonaktifkan dan Node dilepas.");
    }
}
