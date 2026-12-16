<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Notifier;
use App\Services\WidsClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class CashierRegisterController extends Controller
{
    public function create()
    {
        return view('auth.cashier-register');
    }

    public function store(Request $request, Notifier $notifier, WidsClient $wids)
    {
        $data = $request->validate([
            'name'         => ['required', 'string', 'max:100'],
            'nik'          => ['required', 'digits:16', 'unique:users,nik'],
            'email'        => ['required', 'email', 'unique:users,email'],
            'phone'        => ['required', 'string', 'max:20'],
            'address'      => ['required', 'string', 'max:255'],
            'ktp_photo'    => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'selfie_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'password'     => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'nik.digits'            => 'NIK harus terdiri dari 16 digit angka.',
            'nik.unique'            => 'NIK ini sudah terdaftar sebelumnya.',
            'email.unique'          => 'Email ini sudah terdaftar.',
            'ktp_photo.required'    => 'Foto KTP wajib diunggah.',
            'selfie_photo.required' => 'Foto diri (selfie) wajib diunggah.',
        ]);

        $ktpPath    = $request->file('ktp_photo')->store('cashiers/ktp', 'public');
        $selfiePath = $request->file('selfie_photo')->store('cashiers/selfie', 'public');

        $cashier = User::create([
            'name'        => trim($data['name']),
            'nik'         => $data['nik'],
            'email'       => strtolower(trim($data['email'])),
            'phone'       => trim($data['phone']),
            'address'     => trim($data['address']),
            'ktp_path'    => $ktpPath,
            'selfie_path' => $selfiePath,
            'password'    => Hash::make($data['password']),
            'role'        => User::ROLE_CASHIER,
            'status'      => User::STATUS_PENDING,
        ]);

        $wids->syncCashier([
            'name'             => $cashier->name,
            'email'            => $cashier->email,
            'nik'              => $cashier->nik,
            'phone'            => $cashier->phone,
            'address'          => $cashier->address,
            'ktp_photo_url'    => url(Storage::url($ktpPath)),
            'selfie_photo_url' => url(Storage::url($selfiePath)),
            'status'           => 'pending',
        ]);

        $notifier->send("🆕 *Pendaftaran Mitra Kasir Baru*\nNama: {$data['name']}\nNIK: {$data['nik']}\nWA: {$data['phone']}\nSilakan verifikasi KTP & tetapkan Node di panel Admin Pengelola.");

        return redirect()->route('login')
            ->with('status', 'Pendaftaran dan berkas identitas terkirim! Silakan tunggu Admin Pengelola menyetujui dan menetapkan lokasi Node Anda.');
    }
}
