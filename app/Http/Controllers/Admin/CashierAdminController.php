<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\WidsClient;
use Illuminate\Http\Request;

class CashierAdminController extends Controller
{
    public function index(WidsClient $wids)
    {
        $cashiers = User::where('role', User::ROLE_CASHIER)
            ->orderByRaw("CASE status WHEN 'pending' THEN 1 WHEN 'active' THEN 2 ELSE 3 END")
            ->latest()
            ->get();

        $nodes = $wids->getNodes();

        return view('admin.cashiers', compact('cashiers', 'nodes'));
    }

    public function approve(Request $request, User $user, WidsClient $wids)
    {
        abort_unless($user->isCashier(), 404);

        if ($request->filled('node_code')) {
            $nodes = collect($wids->getNodes())->keyBy('code');
            $code = $request->input('node_code');

            if ($nodes->has($code)) {
                $user->node_code = $code;
                $user->node_name = $nodes->get($code)['name'] ?? $code;
            }
        }

        $user->status = User::STATUS_ACTIVE;
        $user->save();

        return back()->with('success', "Kasir {$user->name} disetujui di node {$user->node_name}.");
    }

    public function reject(User $user)
    {
        abort_unless($user->isCashier(), 404);

        $user->update(['status' => User::STATUS_REJECTED]);

        return back()->with('success', "Akun kasir {$user->name} ditolak/dinonaktifkan.");
    }
}
