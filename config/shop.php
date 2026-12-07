<?php

return [
    'name'       => env('SHOP_NAME', 'WiFi Voucher'),
    'tagline'    => env('SHOP_TAGLINE', 'Internet cepat, bayar sesuai kebutuhan.'),
    'location'   => env('SHOP_LOCATION', ''),
    'wifi_name'  => env('SHOP_WIFI_NAME', ''),          // nama Wi-Fi (SSID) yang dipancarkan ESP32
    'contact_wa' => env('SHOP_CONTACT_WA', ''),       // nomor WhatsApp admin, format 628xxxxxxxxxx

    // Portal login Wi-Fi (mengikuti IP host aktif secara otomatis jika portal_url kosong)
    'portal_url'  => env('SHOP_PORTAL_URL'),
    'portal_port' => (int) env('SHOP_PORTAL_PORT', 8000),
    'portal_path' => env('SHOP_PORTAL_PATH', '/hotspot/login'),

    // Koneksi ke dasbor WIDS (server-ke-server; kunci tidak pernah dikirim ke browser pelanggan)
    'wids' => [
        'url'     => env('WIDS_API_URL', 'http://127.0.0.1:8000/api'),
        'key'     => env('WIDS_SHOP_API_KEY'),
        'timeout' => 8,
    ],

    // Instruksi pembayaran manual
    'payment' => [
        'bank_name'    => env('SHOP_BANK_NAME', ''),
        'bank_account' => env('SHOP_BANK_ACCOUNT', ''),
        'bank_holder'  => env('SHOP_BANK_HOLDER', ''),
        'qris_image'   => env('SHOP_QRIS_IMAGE', ''),  // nama file di folder public/, mis. qris.png
    ],

    // Notifikasi Telegram untuk admin (opsional)
    'telegram' => [
        'token'   => env('SHOP_TELEGRAM_BOT_TOKEN'),
        'chat_id' => env('SHOP_TELEGRAM_CHAT_ID'),
    ],

    // Maksimal pesanan berstatus "menunggu" per nomor HP (mencegah spam)
    'max_pending_per_phone' => 3,
];
