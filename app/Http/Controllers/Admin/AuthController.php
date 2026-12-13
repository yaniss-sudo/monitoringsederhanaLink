<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\WidsClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function show()
    {
        return view('admin.login');
    }

    public function login(Request $request, WidsClient $wids)
    {
        $cred = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // 1. Cek apakah email ini adalah Admin Pengelola wids-shop yang dibuat oleh Admin Master WIDS
        try {
            $shopAdmin = $wids->verifyShopAdminLogin($cred['email'], $cred['password']);

            if ($shopAdmin !== null) {
                $localAdmin = User::updateOrCreate(
                    ['email' => $shopAdmin['email']],
                    [
                        'name'     => $shopAdmin['name'],
                        'phone'    => $shopAdmin['phone'] ?? null,
                        'password' => Hash::make($cred['password']),
                        'role'     => User::ROLE_ADMIN,
                        'status'   => User::STATUS_ACTIVE,
                    ]
                );

                Auth::login($localAdmin);
                $request->session()->regenerate();

                return redirect()->route('admin.orders');
            }
        } catch (\RuntimeException $e) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => $e->getMessage()]);
        }

        // 2. Cek akun lokal (Kasir / Mitra Toko atau Admin cadangan lokal)
        if (!Auth::attempt($cred)) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau kata sandi salah.']);
        }

        $user = Auth::user();

        if ($user->status === User::STATUS_PENDING) {
            Auth::logout();
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun kasir Anda masih menunggu verifikasi Admin Pengelola Toko.']);
        }

        if ($user->status !== User::STATUS_ACTIVE) {
            Auth::logout();
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun Anda ditolak atau dinonaktifkan.']);
        }

        if ($user->isCashier() && !$user->node_code) {
            Auth::logout();
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Lokasi Node penugasan Anda belum ditetapkan oleh Admin Pengelola.']);
        }

        $request->session()->regenerate();

        return redirect()->route('admin.orders');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing');
    }
}
