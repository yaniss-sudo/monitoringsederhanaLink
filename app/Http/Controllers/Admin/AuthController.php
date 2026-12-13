<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function show()
    {
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $cred = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (!Auth::attempt($cred)) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau kata sandi salah.']);
        }

        $user = Auth::user();

        if ($user->status === User::STATUS_PENDING) {
            Auth::logout();
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun kasir Anda masih menunggu persetujuan Admin.']);
        }

        if ($user->status !== User::STATUS_ACTIVE) {
            Auth::logout();
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun Anda dinonaktifkan atau pendaftaran ditolak.']);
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
