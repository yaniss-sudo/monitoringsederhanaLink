# WIDS Shop — Web Pelanggan & Pemesanan Voucher Wi-Fi

Aplikasi Laravel **terpisah** dari **OVERSEE** (dasbor administrator & mesin WIDS) yang berfungsi sebagai etalase pelanggan dan kasir ringan. Pelanggan dapat melihat paket, memesan voucher, mengunggah bukti bayar langsung di dalam *captive portal*, menerima kode voucher, dan mengecek sisa waktu aktif.

```
 Pelanggan (HP) ──► [ WIDS Shop :8080 ]  ──(server ke server, Bearer WIDS_SHOP_API_KEY)──►  [ OVERSEE :8000 ]
 • Landing & katalog paket                                                                 • POST /api/shop/vouchers
 • Pesanan & upload bukti bayar lokal                                                      • GET  /api/shop/vouchers/{code}
 • Tombol Login Wi-Fi otomatis                                                             • Tabel vouchers (sumber kebenaran)
 • Cek sisa waktu voucher                                                                  • Portal login /hotspot/login & ESP32
 • Panel kasir /admin (SQLite sendiri)
```

## Pembagian Tugas Sistem

| Data & Peran | Disimpan & Dikelola di |
|---|---|
| Katalog paket, data pesanan, bukti transfer, akun kasir/admin toko | **WIDS Shop (`:8080`)** — SQLite sendiri |
| Kode voucher, masa aktif, penguncian MAC perangkat, kebijakan router | **OVERSEE (`:8000`)** — SQLite utama & ESP32 |

WIDS Shop tidak memiliki akses langsung ke database OVERSEE; seluruh penerbitan dan pengecekan status voucher berjalan melalui dua endpoint API terautentikasi (`WIDS_SHOP_API_KEY`).

---

## 1. Alur Transaksi

1. **Pemesanan:** Pelanggan membuka landing page (baik langsung dari Wi-Fi `ESP-Router` melalui *Walled Garden* port `8080` maupun lewat tautan eksternal), memilih paket, lalu mengisi nama dan nomor WhatsApp.
2. **Pembayaran & Unggah Bukti Lokal:** Muncul **kode pesanan** (12 karakter acak), instruksi transfer (nomor rekening dan/atau QRIS), serta formulir **unggah bukti transfer lokal**. Pelanggan dapat langsung mengunggah foto struk/screenshot tanpa perlu keluar dari jendela *captive portal*.
3. **Konfirmasi Admin:** Admin menerima notifikasi Telegram (opsional), memeriksa foto bukti transfer melalui tombol **Lihat Bukti** di panel `/admin/pesanan`, lalu menekan **Sudah dibayar**.
4. **Penerbitan Voucher:** WIDS Shop memanggil `POST /api/shop/vouchers` di OVERSEE. Halaman pesanan pelanggan (yang memperbarui diri otomatis setiap 20 detik) menampilkan kode voucher beserta tombol **Login Wi-Fi Sekarang**.
5. **Aktivasi Internet:** Pelanggan menekan tombol login (atau membuka portal Wi-Fi `ESP-Router`), kode voucher tersalin/terisi otomatis, dan perangkat langsung terhubung ke internet. Menu **Cek sisa waktu** menampilkan status dan sisa durasi voucher.

> **Tahan Gangguan (Idempoten):** Bila OVERSEE sedang tidak aktif saat admin menekan **Sudah dibayar**, status lunas tetap tersimpan dan tombol **Terbitkan ulang** akan muncul. Penerbitan ulang aman karena OVERSEE mengenali kode pesanan (`external_ref`) yang sama sehingga tidak akan membuat voucher ganda.

---

## 2. Kebutuhan

- **PHP ^8.3** dan **Composer** (versi yang sama dengan OVERSEE)
- Ekstensi **`pdo_sqlite`** dan **`fileinfo`** (untuk validasi unggahan gambar bukti bayar)
- **Tidak perlu Node/npm:** seluruh gaya tampilan (CSS) tertanam langsung di template Blade tanpa CDN atau font eksternal sehingga tetap tampil sempurna saat pelanggan belum memiliki akses internet.

---

## 3. Instalasi

```bash
# 1. Buat proyek Laravel baru (di folder terpisah dari OVERSEE)
composer create-project laravel/laravel wids-shop
cd wids-shop

# 2. Salin seluruh file WIDS Shop ke dalam proyek (timpa routes/web.php)
cp -r ../shop-overlay/app ../shop-overlay/config ../shop-overlay/database ../shop-overlay/resources ../shop-overlay/routes ../shop-overlay/tests .

# 3. Siapkan file .env
cp .env.shop.example .env
php artisan key:generate

# 4. Buat WIDS_SHOP_API_KEY (salin hasil yang sama persis ke .env milik OVERSEE)
php -r "echo bin2hex(random_bytes(24)) . PHP_EOL;"

# 5. Siapkan database SQLite sendiri, migrasi, storage link, dan paket awal
touch database/database.sqlite
php artisan migrate
php artisan storage:link
php artisan db:seed --class=PackageSeeder

# 6. Buat akun admin/kasir toko
php artisan shop:admin-create admin@contoh.com --name="Admin Toko"

# 7. Jalankan server di port 8080 (sementara OVERSEE berjalan di port 8000)
php artisan serve --host=0.0.0.0 --port=8080
```

Pastikan pada sisi **OVERSEE (`:8000`)** endpoint `routes/shop_api.php` sudah aktif dan pada firmware **ESP32** port `8080` (`SHOP_PORT`) telah diizinkan di *Walled Garden*.

---

## 4. Konfigurasi `.env`

Setelah mengubah `.env`, selalu jalankan `php artisan config:clear`.

| Variabel | Keterangan |
|---|---|
| `WIDS_API_URL` | Alamat API OVERSEE dari sisi server, mis. `http://127.0.0.1:8000/api` |
| `WIDS_SHOP_API_KEY` | Kunci rahasia API (48 karakter hex), **wajib sama persis** dengan `.env` OVERSEE |
| `SHOP_NAME`, `SHOP_TAGLINE`, `SHOP_LOCATION` | Identitas usaha yang tampil di header dan footer landing page |
| `SHOP_WIFI_NAME` | Nama SSID Wi-Fi yang dipancarkan ESP32 (mis. `ESP-Router`) |
| `SHOP_PORTAL_URL` | Tujuan tombol **Login Wi-Fi Sekarang**. Disarankan `http://192.168.50.1` agar melewati gateway ESP32 sehingga MAC perangkat ikut terbaca otomatis |
| `SHOP_PORTAL_PORT`, `SHOP_PORTAL_PATH` | Cadangan port (`8000`) dan path (`/hotspot/login`) jika `SHOP_PORTAL_URL` dikosongkan |
| `SHOP_BANK_NAME`, `SHOP_BANK_ACCOUNT`, `SHOP_BANK_HOLDER` | Detail rekening/e-wallet untuk pembayaran manual |
| `SHOP_QRIS_IMAGE` | Nama file gambar QRIS di folder `public/` (mis. `qris.png`), kosongkan bila tidak ada |
| `SHOP_CONTACT_WA` | Nomor WhatsApp admin (format `628...`) untuk tombol bantuan alternatif |
| `SHOP_TELEGRAM_BOT_TOKEN`, `SHOP_TELEGRAM_CHAT_ID` | Token bot & Chat ID Telegram untuk notifikasi pesanan baru dan unggahan bukti bayar (opsional) |

---

## 5. Mengelola Toko

Buka `http://<IP-SERVER>:8080/admin/login` untuk masuk ke panel pengelola:

- **Pesanan (`/admin/pesanan`):**
  - Filter berdasarkan tab **Menunggu**, **Lunas**, **Ditolak**, dan **Semua**.
  - Klik **Lihat Bukti** untuk memeriksa pratinjau foto struk transfer yang diunggah pelanggan.
  - Gunakan tombol **Sudah dibayar** (menerbitkan voucher otomatis), **Tolak**, atau **Terbitkan ulang** (jika sebelumnya gagal terhubung ke OVERSEE).
  - Nomor WhatsApp pelanggan otomatis menjadi tautan `wa.me`.
- **Kelola Paket (`/admin/paket`):**
  - Tambah, ubah, aktifkan/nonaktifkan, atau hapus paket internet (durasi 5 hingga 10.080 menit sesuai batas OVERSEE).
  - Perubahan atau penghapusan paket tidak memengaruhi riwayat pesanan lama karena detail paket disalin ke setiap transaksi.

---

## 6. Referensi Rute

| Metode | URL | Fungsi |
|---|---|---|
| `GET` | `/` | Landing page dan daftar paket aktif |
| `GET` / `POST` | `/paket/{id}/pesan` | Formulir pemesanan voucher |
| `GET` | `/pesanan/{kode}` | Status pesanan, instruksi bayar, kode voucher, dan tombol login Wi-Fi |
| `POST` | `/pesanan/{kode}/bukti` | Unggah foto bukti transfer lokal (JPG/PNG/WebP, maks. 4 MB) |
| `GET` / `POST` | `/cek` | Cek status dan sisa waktu aktif voucher |
| `GET` / `POST` | `/admin/login` | Halaman masuk admin/kasir toko |
| `GET` | `/admin/pesanan` | Manajemen pesanan, verifikasi bukti bayar, dan penerbitan voucher |
| `GET` | `/admin/paket` | Manajemen katalog paket Wi-Fi |

---

## 7. Pengujian

```bash
php artisan test
```

Pengujian mencakup: pembuatan pesanan dan normalisasi nomor WhatsApp, pembatasan pesanan tertunda per nomor, hak akses panel admin, penerbitan voucher dengan simulasi HTTP OVERSEE (`Http::fake`), pemulihan gagal terbit (*retry*), pencegahan klik ganda, cek sisa waktu voucher, serta manajemen paket.

---

## 8. Troubleshooting

| Gejala | Penyebab & Solusi |
|---|---|
| Muncul *"Server WIDS tidak dapat dihubungi"* saat menekan **Sudah dibayar** | Server OVERSEE (`:8000`) belum dijalankan atau `WIDS_API_URL` salah. Jalankan OVERSEE lalu klik **Terbitkan ulang**. |
| *"WIDS menolak permintaan (HTTP 401)"* | Nilai `WIDS_SHOP_API_KEY` di `.env` WIDS Shop dan OVERSEE berbeda. Samakan lalu jalankan `php artisan config:clear` di kedua proyek. |
| *"HTTP 503"* saat menerbitkan voucher | `WIDS_SHOP_API_KEY` belum diisi di `.env` OVERSEE (minimal 32 karakter) atau konfigurasi belum di-clear. |
| *"HTTP 404"* saat menerbitkan voucher | Baris `require __DIR__ . '/shop_api.php';` belum dimuat di `routes/api.php` milik OVERSEE. |
| Foto bukti transfer gagal tampil di panel admin | Jalankan `php artisan storage:link` dan pastikan folder `storage/app/public` dapat ditulis oleh server. |
| Pelanggan tidak bisa membuka toko dari Wi-Fi `ESP-Router` | Port `8080` (`SHOP_PORT`) belum diizinkan pada *Walled Garden* firmware ESP32, atau terblokir firewall laptop (`firewalld`/`ufw`). |
| Tombol **Login Wi-Fi Sekarang** tidak mendeteksi MAC perangkat | Set `SHOP_PORTAL_URL=http://192.168.50.1` di `.env` agar browser melewati gateway ESP32 terlebih dahulu. |
| `attempt to write a readonly database` | Beri izin tulis pada folder database dan storage: `chmod -R ug+rw database storage bootstrap/cache`. |
| Waktu berakhir voucher bergeser beberapa jam | Samakan `APP_TIMEZONE=Asia/Jakarta` di `.env` WIDS Shop dan OVERSEE. |

---

## 9. Keamanan & Batasan

- **Keamanan Aplikasi:**
  - `WIDS_SHOP_API_KEY` hanya dipakai dalam komunikasi *server-to-server* dan tidak pernah dikirim ke browser pelanggan.
  - Kode pesanan menggunakan 12 karakter acak; akses halaman pesanan dibatasi 30 permintaan/menit per IP.
  - Unggahan bukti bayar divalidasi ketat (hanya gambar `jpg`, `jpeg`, `png`, `webp` maksimal 4 MB) dan dibatasi 10 unggahan/menit per IP.
  - Pemesanan dibatasi 5 permintaan/menit per IP dengan maksimal 3 pesanan berstatus *menunggu* per nomor WhatsApp.
  - Pengecekan sisa waktu (`/cek`) dibatasi 10 permintaan/menit per IP dan tidak menampilkan alamat MAC pengguna.
  - Login admin dibatasi 5 percobaan/menit.
- **Batasan & Catatan Operasional:**
  - Konfirmasi pembayaran bersifat manual (admin memverifikasi foto bukti bayar atau mutasi rekening/QRIS sebelum menekan **Sudah dibayar**).
  - Akses pelanggan dari dalam jaringan Wi-Fi `ESP-Router` menggunakan HTTP lokal (`:8080` dan `:8000`) karena *Walled Garden* ESP32 menyaring paket berdasarkan IP dan port tujuan.
  - Sebelum digunakan secara publik di internet (misalnya lewat *reverse proxy* atau tunnel), atur `APP_ENV=production` dan `APP_DEBUG=false`.
