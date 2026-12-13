<?php

namespace Database\Seeders;

use App\Models\CashierStock;
use App\Models\Package;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Panggil PackageSeeder jika ada, atau buat paket bawaan
        $packages = [
            ['name' => 'Paket 1 Jam',  'duration_minutes' => 60,    'price' => 2000,  'sort_order' => 1],
            ['name' => 'Paket 3 Jam',  'duration_minutes' => 180,   'price' => 5000,  'sort_order' => 2],
            ['name' => 'Paket 1 Hari', 'duration_minutes' => 1440,  'price' => 10000, 'sort_order' => 3],
            ['name' => 'Paket 7 Hari', 'duration_minutes' => 10080, 'price' => 50000, 'sort_order' => 4],
        ];

        $packageModels = [];
        foreach ($packages as $pkg) {
            $packageModels[] = Package::updateOrCreate(
                ['name' => $pkg['name']],
                [
                    'duration_minutes' => $pkg['duration_minutes'],
                    'price'            => $pkg['price'],
                    'is_active'        => true,
                    'sort_order'       => $pkg['sort_order'],
                ]
            );
        }

        // 2. Akun Admin Pengelola Cadangan Lokal (utama tetap via SSO OVERSEE: pengelola@shop.local)
        User::updateOrCreate(
            ['email' => 'pengelola@shop.local'],
            [
                'name'     => 'Admin Pengelola Toko',
                'phone'    => '081234567890',
                'password' => Hash::make('password123'),
                'role'     => User::ROLE_ADMIN,
                'status'   => User::STATUS_ACTIVE,
            ]
        );

        // 3. Dua Mitra Kasir Dummy Aktif (terikat 1:1 pada Node ID 1 dan 2 dari seeder OVERSEE)
        $dummyCashiers = [
            [
                'email'     => 'kasir.lab@shop.local',
                'name'      => 'Mitra Kasir Lab',
                'nik'       => '1173010101010001',
                'phone'     => '081200000001',
                'address'   => 'Gedung Lab Komputer Lt. 2',
                'node_code' => '1',
                'node_name' => 'Node Lab Jaringan (Gedung Lab Komputer Lt. 2)',
            ],
            [
                'email'     => 'kasir.kantin@shop.local',
                'name'      => 'Mitra Kasir Kantin',
                'nik'       => '1173010101010002',
                'phone'     => '081200000002',
                'address'   => 'Area Kantin Kampus',
                'node_code' => '2',
                'node_name' => 'Node Kantin Utama (Area Kantin Kampus)',
            ],
        ];

        foreach ($dummyCashiers as $cData) {
            $cashier = User::updateOrCreate(
                ['email' => $cData['email']],
                [
                    'name'      => $cData['name'],
                    'nik'       => $cData['nik'],
                    'phone'     => $cData['phone'],
                    'address'   => $cData['address'],
                    'password'  => Hash::make('password123'),
                    'role'      => User::ROLE_CASHIER,
                    'status'    => User::STATUS_ACTIVE,
                    'node_code' => $cData['node_code'],
                    'node_name' => $cData['node_name'],
                ]
            );

            // Beri stok awal 10 voucher per paket agar etalase langsung siap dites
            foreach ($packageModels as $pm) {
                CashierStock::updateOrCreate(
                    [
                        'user_id'    => $cashier->id,
                        'package_id' => $pm->id,
                    ],
                    ['remaining_qty' => 10]
                );
            }
        }
    }
}
