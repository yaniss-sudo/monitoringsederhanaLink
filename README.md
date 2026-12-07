# Web Pelanggan — landing page, pesan voucher, cek sisa waktu

Aplikasi Laravel **terpisah** dari dasbor WIDS. Pelanggan bisa melihat paket, memesan voucher,
membayar, menerima kode voucher, dan mengecek sisa waktu. Admin mengonfirmasi pembayaran dari
panel kecil di aplikasi ini.

```
 Pelanggan (HP) ──► [ Web pelanggan :8080 ]  ──(server ke server, Bearer WIDS_SHOP_API_KEY)──►  [ Dasbor WIDS :8000 ]
                     • landing & paket                                                           • /api/shop/vouchers
                     • pesanan + pembayaran manual                                               • tabel vouchers (sumber kebenaran)
                     • cek sisa waktu                                                            • portal login voucher + ESP32
                     • panel admin (DB sendiri)
```

Pembagian tugas:

| Data | Disimpan di |
|---|---|
| Paket, pesanan, akun admin toko | database web pelanggan (SQLite sendiri) |
| Voucher (kode, masa aktif, MAC pengguna) | dasbor WIDS |

Web pelanggan tidak punya akses ke database WIDS. Ia hanya memanggil dua endpoint API.

## Alur

1. Pelanggan membuka landing page, memilih paket, mengisi nama dan WhatsApp.
2. Muncul **kode pesanan** (12 karakter acak) dan instruksi bayar (rekening dan/atau QRIS).
3. Admin menerima notifikasi Telegram (opsional), mengecek pembayaran, lalu menekan **Sudah dibayar**.
4. Aplikasi memanggil WIDS untuk menerbitkan voucher. Halaman pesanan pelanggan (yang memperbarui diri tiap 20 detik) menampilkan kode voucher.
5. Pelanggan login di portal Wi-Fi dengan kode itu. Menu **Cek sisa waktu** menampilkan status dan sisa waktunya.

Bila WIDS sedang mati saat admin menekan "Sudah dibayar", pembayaran tetap tercatat dan tombol
**Terbitkan ulang** muncul. Penerbitan ulang aman: WIDS mengenali kode pesanan yang sama dan tidak membuat voucher ganda.

## Kebutuhan

- PHP ^8.3 dan Composer (versi yang sama dengan dasbor WIDS)
- Ekstensi `pdo_sqlite`
- Tidak perlu Node/npm: semua CSS ditanam di halaman (pelanggan yang belum login hanya bisa menjangkau server ini, jadi tanpa CDN atau font luar)

## Instalasi

Folder `shop-overlay` adalah **tumpukan file** yang ditaruh di atas proyek Laravel baru.

```bash
# 1. Buat proyek Laravel baru (di luar folder dasbor WIDS)
composer create-project laravel/laravel wids-shop
cd wids-shop

# 2. Salin isi folder shop-overlay ke dalamnya (menimpa routes/web.php).
#    README.md dan .env.shop.example tidak perlu disalin.
#    Contoh, bila folder shop-overlay berada di sebelah proyek baru:
cp -r ../shop-overlay/app ../shop-overlay/config ../shop-overlay/database ../shop-overlay/resources ../shop-overlay/routes ../shop-overlay/tests .

# 3. .env
#    Gabungkan isi .env.shop.example ke .env (kunci APP_KEY dibuat di langkah berikut)
php artisan key:generate
php -r "echo bin2hex(random_bytes(24)) . PHP_EOL;"

# 4. Database SQLite SENDIRI + migrasi + contoh paket
touch database/database.sqlite
php artisan migrate
php artisan db:seed --class=PackageSeeder

# 5. Akun admin toko
php artisan shop:admin-create admin@contoh.com --name="Admin Toko"

# 6. Jalankan di port 8080 (dasbor WIDS tetap di 8000)
php artisan serve --host=0.0.0.0 --port=8080
```

Pasang juga **patch WIDS** (folder `wids-patch-shop-api`) di sisi dasbor dan ubah firmware ESP32.
Panduannya ada di `wids-patch-shop-api/README-PATCH.md`. Tanpa itu, pembelian dan cek sisa waktu tidak akan jalan.

## Konfigurasi `.env`

Lihat `.env.shop.example` untuk daftar lengkap. Yang wajib:

| Variabel | Isi |
|---|---|
| `WIDS_API_URL` | Alamat API WIDS dari sisi server, mis. `http://127.0.0.1:8000/api` |
| `WIDS_SHOP_API_KEY` | Kunci rahasia, **sama persis** dengan di `.env` WIDS (min. 32 karakter) |
| `SHOP_NAME`, `SHOP_TAGLINE`, `SHOP_LOCATION` | Tampilan landing page |
| `SHOP_BANK_*` dan/atau `SHOP_QRIS_IMAGE` | Instruksi pembayaran. Untuk QRIS, taruh gambarnya di `public/` lalu isi nama filenya. |
| `SHOP_CONTACT_WA` | Nomor WhatsApp admin (format `628...`) untuk tombol bantuan |
| `SHOP_WIFI_NAME` | Nama Wi-Fi yang tampil di petunjuk pemakaian voucher |

Setelah mengubah `.env`: `php artisan config:clear`.

## Mengelola toko

Buka `http://IP-SERVER:8080/admin/login`.

- **Pesanan**: tab Menunggu / Lunas / Ditolak / Semua. Tombol *Sudah dibayar*, *Tolak*, *Terbitkan ulang*. Nomor WhatsApp pelanggan menjadi tautan `wa.me`.
- **Kelola paket**: tambah, ubah, sembunyikan, hapus. Durasi 5 sampai 10.080 menit (batas yang diterima WIDS). Riwayat pesanan tidak berubah saat paket diedit atau dihapus karena data paket disalin ke tiap pesanan.

## Rute

| URL | Fungsi |
|---|---|
| `/` | Landing page + daftar paket |
| `/paket/{id}/pesan` | Formulir pesan |
| `/pesanan/{kode}` | Status pesanan, instruksi bayar, kode voucher |
| `/cek` | Cek sisa waktu voucher |
| `/admin/login`, `/admin/pesanan`, `/admin/paket` | Panel admin |

## Pengujian

```bash
php artisan test
```

Mencakup: pemesanan dan normalisasi nomor, batas pesanan menunggu, hak akses admin, penerbitan voucher
(dengan WIDS dipalsukan lewat `Http::fake`), gagal terbit lalu diulang, klik ganda, cek sisa waktu, dan kelola paket.

## Troubleshooting

| Gejala | Penyebab / solusi |
|---|---|
| Admin menekan "Sudah dibayar" lalu muncul "Server WIDS tidak dapat dihubungi" | WIDS mati atau `WIDS_API_URL` salah. Setelah diperbaiki, tekan **Terbitkan ulang**. |
| "WIDS menolak permintaan (HTTP 401)" | `WIDS_SHOP_API_KEY` berbeda antara dua aplikasi. |
| "HTTP 503" | Kunci belum diisi di `.env` WIDS (atau kurang dari 32 karakter), atau `config:clear` belum dijalankan. |
| "HTTP 404" | Baris `require __DIR__ . '/shop_api.php';` belum ditambahkan di `routes/api.php` WIDS. |
| Pelanggan tidak bisa membuka halaman ini dari Wi-Fi ESP32 | Firmware belum diubah (walled garden), atau port 8080 diblokir firewall server. |
| Gambar QRIS tidak muncul | File tidak ada di `public/` atau nama di `SHOP_QRIS_IMAGE` salah. |
| `attempt to write a readonly database` | `chmod -R ug+rw database storage bootstrap/cache` |
| Waktu berakhir voucher bergeser beberapa jam | Samakan `APP_TIMEZONE` di kedua aplikasi. |

## Keamanan

- Kunci API hanya dipakai dari server ke server dan tidak pernah dikirim ke browser.
- Kode pesanan 12 karakter acak; halaman pesanan dibatasi 30 permintaan per menit per IP.
- Cek sisa waktu dibatasi 10 permintaan per menit per IP (kode voucher hanya 6 karakter, jadi mencegah tebak-tebakan) dan tidak menampilkan MAC perangkat.
- Pemesanan dibatasi 5 per menit per IP, dan maksimal 3 pesanan menunggu per nomor WhatsApp.
- Login admin dibatasi 5 percobaan per menit.
- Semua keluaran di-escape oleh Blade. Pesan Telegram berupa teks biasa dan tidak memuat kode voucher.

Sebelum dipakai sungguhan: `APP_ENV=production`, `APP_DEBUG=false`, pasang HTTPS bila web ini dibuka dari internet,
dan jangan membagikan `.env` atau `database.sqlite`.

## Batasan

- Pembayaran **manual**; belum ada payment gateway. Admin harus mengecek mutasi rekening/QRIS sendiri.
- Halaman pesanan dilindungi hanya oleh kode pesanan yang sulit ditebak (siapa pun yang memegang tautannya bisa melihat voucher).
- Satu admin toko = semua hak sama (tidak ada peran).
- Pelanggan di Wi-Fi ESP32 mengakses lewat HTTP biasa (walled garden hanya mengizinkan IP:port, bukan HTTPS).
- **Kode belum dijalankan.** Lingkungan tempat kode ini ditulis tidak memiliki PHP, jadi belum ada
  `php artisan test` yang dijalankan. Hanya dilakukan pemeriksaan tanda kurung/direktif secara kasar.
  Kemungkinan ada perbaikan kecil saat uji pertama, terutama bila versi Laravel Anda berbeda dari bawaan `composer create-project`.
