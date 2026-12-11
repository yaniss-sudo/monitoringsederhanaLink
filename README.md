# WIDS Shop — Web Pelanggan & Pemesanan Voucher Wi-Fi

Aplikasi Laravel **terpisah** dari **OVERSEE** (dasbor administrator & mesin WIDS) yang berfungsi sebagai etalase pelanggan dan kasir otomatis. Pelanggan dapat melihat paket, memesan voucher, mengunggah bukti bayar langsung di dalam *captive portal* maupun akses publik, menerima kode voucher secara instan setelah diverifikasi otomatis oleh **Payment Gateway Simulator (OCR)**, dan mengecek sisa waktu aktif.

```text
 Pelanggan (HP) ──► [ WIDS Shop :8080 ]  ──(127.0.0.1, Bearer GATEWAY_API_KEY)──►  [ Payment Gateway :8090 ] (Privat)
- Landing & katalog paket                                                            • Tesseract OCR bukti transfer
- Upload bukti bayar lokal                                                           • Validasi nominal & akun kasir
- Polling status otomatis                                                            • Anti-duplikat SHA-256
- Tombol Login Wi-Fi otomatis                                                        • Webhook HMAC-SHA256 ──┐
- Cek sisa waktu voucher                                                                                      │
- Panel kasir /admin (SQLite)  ◄─────────(POST /api/payment/webhook + HMAC Signature)─────────────────────────┘
         │
         └──────────────(server ke server, Bearer WIDS_SHOP_API_KEY)──────────────►  [ OVERSEE :8000 ]
                                                                                      • POST /api/shop/vouchers
                                                                                      • GET  /api/shop/vouchers/{code}
                                                                                      • Tabel vouchers & ESP32 Router
```

## Pembagian Tugas Sistem

| Data & Peran | Disimpan & Dikelola di |
|---|---|
| Katalog paket, data pesanan, arsip bukti transfer, akun admin cadangan | **WIDS Shop (`:8080`)** — SQLite toko |
| Verifikasi OCR bukti transfer, pengecekan akun kasir resmi, anti-duplikat SHA-256, dan *webhook* pelunasan | **Payment Gateway Simulator (`127.0.0.1:8090`)** — SQLite gateway (privat) |
| Kode voucher, masa aktif, penguncian MAC perangkat, kebijakan router & captive portal | **OVERSEE (`:8000`)** — SQLite utama & ESP32 |

WIDS Shop tidak memiliki akses langsung ke database OVERSEE maupun database Payment Gateway; seluruh komunikasi berjalan melalui API terautentikasi (`GATEWAY_API_KEY`, `GATEWAY_WEBHOOK_SECRET`, dan `WIDS_SHOP_API_KEY`).

---

## 1. Alur Transaksi (Otomatis Berbasis OCR + Fallback Manual)

1. **Pemesanan & Registrasi Tagihan:** Pelanggan membuka landing page (baik dari Wi-Fi `ESP-Router` melalui *Walled Garden* port `8080` maupun lewat Cloudflare Tunnel), memilih paket, lalu mengisi nama dan nomor WhatsApp. WIDS Shop membuat pesanan (12 karakter acak) dan secara otomatis mendaftarkan tagihan ke **Payment Gateway (`127.0.0.1:8090`)**.
2. **Pembayaran & Unggah Bukti Lokal:** Halaman pesanan menampilkan QRIS/rekening kasir resmi dan formulir unggah foto struk/screenshot. Pelanggan mengunggah bukti bayar langsung di halaman pesanan.
3. **Verifikasi Otomatis OCR & Akun Kasir (`:8090`):** Backend WIDS Shop meneruskan file bukti bayar secara privat ke `POST /api/transactions/{trxId}/submit-proof` di port `8090`. Gateway memindai gambar dengan **Tesseract OCR** untuk memastikan:
   - File gambar belum pernah dipakai pada transaksi lain (*anti-replay* `SHA-256`).
   - Terbaca kata kunci transaksi berhasil (`BERHASIL`, `SUKSES`, `LUNAS`, `QRIS`, dll.).
   - Nominal yang tercetak cocok persis dengan harga paket pesanan.
   - Identitas penerima/rekening tujuan cocok dengan daftar akun kasir resmi (`GATEWAY_RECIPIENT_ACCOUNTS`).
   Jika salah satu gagal, bukti langsung ditolak dengan pesan alasan spesifik dari OCR.
4. **Webhook & Penerbitan Voucher Instan:** Jika bukti lolos verifikasi OCR, Payment Gateway mengubah status menjadi `SETTLED` dan mengirimkan *webhook* bertanda tangan **HMAC-SHA256** ke `POST /api/payment/webhook` di WIDS Shop. Toko memvalidasi *signature*, menandai pesanan lunas, lalu langsung memanggil `POST /api/shop/vouchers` di **OVERSEE (`:8000`)** untuk menerbitkan kode voucher.
5. **Aktivasi Internet:** Halaman pesanan pelanggan (yang melakukan *polling* JSON setiap 3 detik) langsung menampilkan kode voucher beserta tombol salin/login Wi-Fi tanpa perlu menunggu campur tangan admin.
6. **Cadangan Manual (Fallback):** Apabila server Payment Gateway (`:8090`) sedang tidak aktif, pesanan tetap masuk ke panel `/admin/pesanan` dan dapat dikonfirmasi manual oleh admin melalui tombol **Sudah dibayar**.

> **Tahan Gangguan (Idempoten):** Bila OVERSEE sedang tidak aktif saat pelunasan diterima, status lunas tetap tersimpan dan tombol **Terbitkan ulang** tersedia di panel admin. Penerbitan ulang aman karena OVERSEE mengenali kode pesanan (`external_ref`) yang sama sehingga tidak akan membuat voucher ganda.

---

## 2. Kebutuhan

- **PHP ^8.3** dan **Composer** (versi yang sama dengan OVERSEE)
- Ekstensi **`pdo_sqlite`**, **`fileinfo`**, dan **`curl`** (untuk komunikasi HTTP ke Gateway & OVERSEE)
- **Tesseract OCR** (`tesseract`, `tesseract-data-ind`, `tesseract-data-eng`) terpasang di server yang menjalankan Payment Gateway (`:8090`)
- **Tidak perlu Node/npm:** seluruh gaya tampilan (CSS) dan skrip polling tertanam langsung di template Blade tanpa CDN atau font eksternal sehingga tetap tampil sempurna di dalam *captive portal* sebelum pelanggan memiliki internet.

---

## 3. Instalasi

```bash
# 1. Masuk ke root proyek WIDS Shop (terpisah dari OVERSEE & Payment-simulator)
cd monitoringsederhanaLink

# 2. Pasang dependensi PHP
composer install

# 3. Siapkan file .env
cp .env.example .env
php artisan key:generate

# 4. Buat API key untuk OVERSEE dan Payment Gateway
php -r "echo bin2hex(random_bytes(24)) . PHP_EOL;"

# 5. Siapkan database SQLite sendiri, migrasi, storage link, dan paket awal
touch database/database.sqlite
php artisan migrate
php artisan storage:link
php artisan db:seed --class=PackageSeeder

# 6. Buat akun admin/kasir cadangan toko
php artisan shop:admin-create admin@contoh.com --name="Admin Toko"

# 7. Jalankan server di port 8080 (bersamaan dengan OVERSEE :8000 dan Gateway :8090)
php artisan serve --host=0.0.0.0 --port=8080
```

Pastikan pada sisi **OVERSEE (`:8000`)** endpoint `routes/shop_api.php` sudah aktif, pada **Payment Gateway (`127.0.0.1:8090`)** endpoint `POST /api/transactions/{trxId}/submit-proof` aktif, dan pada firmware **ESP32** port `8080` (`SHOP_PORT`) telah diizinkan di *Walled Garden*.

---

## 4. Konfigurasi `.env`

Setelah mengubah `.env`, selalu jalankan `php artisan config:clear`.

| Variabel | Keterangan |
|---|---|
| `WIDS_API_URL` | Alamat API OVERSEE dari sisi server, mis. `http://127.0.0.1:8000/api` |
| `WIDS_SHOP_API_KEY` | Kunci rahasia API ke OVERSEE (48 karakter hex), **wajib sama persis** dengan `.env` OVERSEE |
| `PAYMENT_GATEWAY_URL` | Alamat internal Payment Gateway Simulator, mis. `http://127.0.0.1:8090` |
| `GATEWAY_API_KEY` | Kunci autentikasi Bearer ke Payment Gateway, **wajib sama persis** dengan `.env` proyek ketiga |
| `GATEWAY_WEBHOOK_SECRET` | Kunci rahasia HMAC-SHA256 untuk memverifikasi *callback* pelunasan dari Payment Gateway |
| `SHOP_NAME`, `SHOP_TAGLINE`, `SHOP_LOCATION` | Identitas usaha yang tampil di header dan footer landing page |
| `SHOP_WIFI_NAME` | Nama SSID Wi-Fi yang dipancarkan ESP32 (mis. `ESP-Router`) |
| `SHOP_PORTAL_URL` | Tujuan tombol **Login Wi-Fi Sekarang**. Disarankan `http://192.168.50.1` agar melewati gateway ESP32 sehingga MAC perangkat ikut terbaca otomatis |
| `SHOP_PORTAL_PORT`, `SHOP_PORTAL_PATH` | Cadangan port (`8000`) dan path (`/hotspot/login`) jika `SHOP_PORTAL_URL` dikosongkan |
| `SHOP_BANK_NAME`, `SHOP_BANK_ACCOUNT`, `SHOP_BANK_HOLDER` | Detail rekening/e-wallet kasir resmi (samakan dengan `GATEWAY_RECIPIENT_ACCOUNTS` di `.env` port `8090`) |
| `SHOP_QRIS_IMAGE` | Nama file gambar QRIS di folder `public/` (mis. `qris.png`), kosongkan bila tidak ada |
| `SHOP_CONTACT_WA` | Nomor WhatsApp admin (format `628...`) untuk tombol bantuan alternatif |
| `SHOP_TELEGRAM_BOT_TOKEN`, `SHOP_TELEGRAM_CHAT_ID` | Token bot & Chat ID Telegram untuk notifikasi pesanan baru dan unggahan bukti bayar (opsional) |

---

## 5. Mengelola Toko

Buka `http://<IP-SERVER>:8080/admin/login` untuk masuk ke panel pengelola:

- **Pesanan (`/admin/pesanan`):**
  - Filter berdasarkan tab **Menunggu**, **Lunas**, **Ditolak**, dan **Semua**.
  - Klik **Lihat Bukti** untuk memeriksa pratinjau foto struk transfer yang diunggah pelanggan.
  - Pesanan yang lolos OCR pada port `8090` akan otomatis berpindah ke tab **Lunas** dan sudah memiliki kode voucher tanpa perlu diklik manual.
  - Tombol **Sudah dibayar**, **Tolak**, atau **Terbitkan ulang** tetap tersedia sebagai kendali cadangan admin.
- **Kelola Paket (`/admin/paket`):**
  - Tambah, ubah, aktifkan/nonaktifkan, atau hapus paket internet (durasi 5 hingga 10.080 menit sesuai batas OVERSEE).
  - Perubahan atau penghapusan paket tidak memengaruhi riwayat pesanan lama karena detail paket disalin ke setiap transaksi.

---

## 6. Referensi Rute

| Metode | URL | Fungsi |
|---|---|---|
| `GET` | `/` | Landing page dan daftar paket aktif |
| `GET` / `POST` | `/paket/{id}/pesan` | Formulir pemesanan voucher & pendaftaran transaksi ke Gateway (`:8090`) |
| `GET` | `/pesanan/{kode}` | Status pesanan, QRIS/rekening kasir, unggah bukti, dan tampilan kode voucher |
| `GET` | `/pesanan/{kode}/status` | Endpoint JSON ringan untuk *fast polling* otomatis setiap 3 detik |
| `POST` | `/pesanan/{kode}/bukti` | Unggah foto bukti bayar lokal & teruskan ke endpoint OCR Payment Gateway (`:8090`) |
| `POST` | `/api/payment/webhook` | Penerima *callback* pelunasan bertanda tangan HMAC-SHA256 dari Payment Gateway (`:8090`) |
| `GET` / `POST` | `/cek` | Cek status dan sisa waktu aktif voucher |
| `GET` / `POST` | `/admin/login` | Halaman masuk admin/kasir toko |
| `GET` | `/admin/pesanan` | Manajemen pesanan, audit bukti bayar, dan penerbitan ulang voucher |
| `GET` | `/admin/paket` | Manajemen katalog paket Wi-Fi |

---

## 7. Pengujian

```bash
php artisan test
```

Untuk pengujian *end-to-end* alur pembayaran otomatis:
1. Pastikan ketiga server berjalan bersamaan (`OVERSEE :8000`, `WIDS Shop :8080`, dan `Payment Gateway :8090`).
2. Buat pesanan baru pada katalog **WIDS Shop (`:8080`)**.
3. Unggah gambar struk pembayaran yang memuat kata kunci transaksi berhasil, nominal yang pas, dan nama/nomor akun kasir resmi yang terdaftar pada `GATEWAY_RECIPIENT_ACCOUNTS`.
4. Dalam ~1 detik, OCR memvalidasi struk, menembak *webhook* ke `:8080`, menerbitkan voucher dari `:8000`, dan halaman pesanan otomatis memuat ulang menampilkan kode voucher aktif.

---

## 8. Troubleshooting

| Gejala | Penyebab & Solusi |
|---|---|
| `no such column: proof_path` saat unggah bukti | Jalankan `php artisan migrate` di proyek **WIDS Shop (`:8080`)** untuk menambahkan kolom bukti bayar pada tabel `orders`. |
| Bukti bayar selalu ditolak dengan *"Penerima pada bukti transfer tidak cocok dengan akun kasir resmi"* | Pastikan nama merchant QRIS atau nomor rekening kasir yang tertera di struk sudah ditambahkan ke `GATEWAY_RECIPIENT_ACCOUNTS` di `.env` proyek ketiga (`:8090`). |
| Bukti bayar ditolak dengan *"Bukti pembayaran ini sudah pernah digunakan"* | Sistem menolak foto struk identik (hash `SHA-256` sama) untuk mencegah penggunaan ulang bukti transfer. Gunakan bukti transaksi baru. |
| Muncul *"Server WIDS tidak dapat dihubungi"* saat penerbitan voucher | Server OVERSEE (`:8000`) belum dijalankan atau `WIDS_API_URL` salah. Jalankan OVERSEE lalu klik **Terbitkan ulang** di panel admin. |
| *"WIDS menolak permintaan (HTTP 401)"* | Nilai `WIDS_SHOP_API_KEY` di `.env` WIDS Shop dan OVERSEE berbeda. Samakan lalu jalankan `php artisan config:clear` di kedua proyek. |
| Foto bukti transfer gagal tampil di panel admin | Jalankan `php artisan storage:link` dan pastikan folder `storage/app/public` dapat ditulis oleh server. |
| Pelanggan tidak bisa membuka toko dari Wi-Fi `ESP-Router` | Port `8080` (`SHOP_PORT`) belum diizinkan pada *Walled Garden* firmware ESP32, atau terblokir firewall laptop (`firewalld`/`ufw`). |
| `attempt to write a readonly database` | Beri izin tulis pada folder database dan storage: `chmod -R ug+rw database storage bootstrap/cache`. |
| Waktu berakhir voucher bergeser beberapa jam | Samakan `APP_TIMEZONE=Asia/Jakarta` di `.env` WIDS Shop, Payment Gateway, dan OVERSEE. |

---

## 9. Keamanan & Batasan

- **Keamanan Aplikasi:**
  - `WIDS_SHOP_API_KEY`, `GATEWAY_API_KEY`, dan `GATEWAY_WEBHOOK_SECRET` hanya dipakai dalam komunikasi *server-to-server* dan tidak pernah dikirim ke browser pelanggan.
  - Server Payment Gateway (`127.0.0.1:8090`) terisolasi di jaringan lokal (`localhost`) tanpa perlu diekspos ke internet publik.
  - Verifikasi *webhook* dari Payment Gateway dilindungi tanda tangan kriptografi **HMAC-SHA256** (`hash_equals`) untuk mencegah pemalsuan status lunas.
  - Kode pesanan menggunakan 12 karakter acak; akses halaman pesanan dibatasi 30 permintaan/menit per IP.
  - Unggahan bukti bayar divalidasi ketat (hanya gambar `jpg`, `jpeg`, `png`, `webp` maksimal 4 MB), diperiksa keunikan hash `SHA-256`, dipindai OCR, dan dibatasi 10 unggahan/menit per IP.
  - Pemesanan dibatasi 5 permintaan/menit per IP dengan maksimal 3 pesanan berstatus *menunggu* per nomor WhatsApp.
  - Pengecekan sisa waktu (`/cek`) dibatasi 10 permintaan/menit per IP dan tidak menampilkan alamat MAC pengguna.
  - Login admin dibatasi 5 percobaan/menit.
- **Batasan & Catatan Operasional:**
  - Akurasi pembacaan Tesseract OCR bergantung pada ketajaman gambar struk/screenshot yang diunggah; apabila pelanggan mengunggah foto buram yang gagal terbaca otomatis, admin tetap dapat memverifikasi dan menyetujuinya secara manual lewat panel `/admin/pesanan`.
  - Akses pelanggan dari dalam jaringan Wi-Fi `ESP-Router` menggunakan HTTP lokal (`:8080` dan `:8000`) karena *Walled Garden* ESP32 menyaring paket berdasarkan IP dan port tujuan.
  - Sebelum digunakan secara publik di internet (misalnya lewat *reverse proxy* atau Cloudflare Tunnel), atur `APP_ENV=production` dan `APP_DEBUG=false`.

Sebelum menggunakan, Terlebih dahulu lakukan instalasi Projec berikut :
1. https://github.com/yaniss-sudo/PaymentsMonitoringSederhana
2. https://github.com/yaniss-sudo/monitoringsederhana
