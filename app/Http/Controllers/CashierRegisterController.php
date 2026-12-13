<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Notifier;
use App\Services\WidsClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class CashierRegisterController extends Controller
{
    public function create(WidsClient $wids)
    {
        $nodes = $wids->getNodes();
        return view('auth.cashier-register', compact('nodes'));
    }

    public function store(Request $request, WidsClient $wids, Notifier $notifier)
    {
        $nodes = collect($wids->getNodes())->keyBy('code');

        $data = $request->validate([
            'name'      => ['required', 'string', 'max:100'],
            'email'     => ['required', 'email', 'unique:users,email'],
            'phone'     => ['required', 'string', 'max:20'],
            'node_code' => ['required', 'string', 'in:' . $nodes->keys()->implode(',')],
            'password'  => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'node_code.in' => 'Lokasi node tidak valid atau sedang tidak aktif di WIDS.',
        ]);

        $selectedNode = $nodes->get($data['node_code']);

        $user = User::create([
            'name'      => $data['name'],
            'email'     => $data['email'],
            'phone'     => $data['phone'],
            'node_code' => $data['node_code'],
            'node_name' => $selectedNode['name'] ?? $data['node_code'],
            'password'  => Hash::make($data['password']),
            'role'      => User::ROLE_CASHIER,
            'status'    => User::STATUS_PENDING,
        ]);

        $notifier->send("🆕 *Pendaftaran Kasir Baru*\nNama: {$user->name}\nNode: {$user->node_name} ({$user->node_code})\nTinjau di panel Admin.");

        return redirect()->route('login')
            ->with('status', 'Pendaftaran berhasil! Tunggu persetujuan Admin sebelum login.');
    }
}
