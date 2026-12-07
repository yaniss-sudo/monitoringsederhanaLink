<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Package;
use Illuminate\Http\Request;

class PackageAdminController extends Controller
{
    public function index()
    {
        return view('admin.packages', ['packages' => Package::ordered()->get()]);
    }

    public function store(Request $request)
    {
        Package::create($this->validated($request) + ['is_active' => true]);

        return back()->with('success', 'Paket ditambahkan.');
    }

    public function update(Request $request, Package $package)
    {
        $package->update($this->validated($request));

        return back()->with('success', 'Paket diperbarui.');
    }

    public function toggle(Package $package)
    {
        $package->update(['is_active' => !$package->is_active]);

        return back()->with('success', $package->is_active ? 'Paket ditampilkan.' : 'Paket disembunyikan.');
    }

    public function destroy(Package $package)
    {
        $package->delete();   // riwayat pesanan tetap aman (data paket disalin ke tiap pesanan)

        return back()->with('success', 'Paket dihapus.');
    }

    private function validated(Request $request): array
    {
        $d = $request->validate([
            'name'             => ['required', 'string', 'max:60'],
            'description'      => ['nullable', 'string', 'max:160'],
            // Batas durasi sama dengan yang diterima WIDS (5 menit - 7 hari)
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:10080'],
            'price'            => ['required', 'integer', 'min:0', 'max:10000000'],
            'sort_order'       => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $d['sort_order'] = (int) ($d['sort_order'] ?? 0);

        return $d;
    }
}
