<?php

namespace Database\Seeders;

use App\Models\Package;
use Illuminate\Database\Seeder;

/** Contoh paket. Ubah harga/durasi dari dasbor admin (menu Paket). */
class PackageSeeder extends Seeder
{
    public function run(): void
    {
        if (Package::count() > 0) {
            return;
        }

        $rows = [
            ['1 Jam',   'Cocok untuk cek email dan chat',        60,    3000],
            ['3 Jam',   'Browsing dan media sosial santai',      180,   5000],
            ['1 Hari',  'Akses sepuasnya selama 24 jam',         1440,  10000],
            ['7 Hari',  'Paling hemat untuk pemakaian rutin',    10080, 50000],
        ];

        foreach ($rows as $i => [$name, $desc, $minutes, $price]) {
            Package::create([
                'name' => $name, 'description' => $desc,
                'duration_minutes' => $minutes, 'price' => $price,
                'is_active' => true, 'sort_order' => $i,
            ]);
        }
    }
}
