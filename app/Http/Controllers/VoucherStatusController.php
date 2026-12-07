<?php

namespace App\Http\Controllers;

use App\Services\WidsClient;
use Illuminate\Http\Request;

class VoucherStatusController extends Controller
{
    public function form()
    {
        return view('check', ['result' => null, 'code' => '']);
    }

    public function check(Request $request, WidsClient $wids)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'regex:/^[A-Za-z0-9]{4,16}$/'],
        ], [
            'code.required' => 'Masukkan kode voucher.',
            'code.regex'    => 'Kode voucher tidak valid. Isi dengan huruf dan angka saja.',
        ]);

        $code = strtoupper($data['code']);

        try {
            $result = $wids->voucherStatus($code);
        } catch (\Throwable $e) {
            return view('check', ['result' => null, 'code' => $code])
                ->withErrors(['code' => 'Layanan sedang sibuk. Coba lagi sebentar lagi.']);
        }

        if ($result === null) {
            return view('check', ['result' => null, 'code' => $code])
                ->withErrors(['code' => 'Kode voucher tidak ditemukan. Periksa kembali kodenya.']);
        }

        return view('check', ['result' => $result, 'code' => $code]);
    }
}
