# WIDS Shop — Web Pelanggan, Mitra Kasir & Pemesanan Voucher Wi-Fi

Aplikasi Laravel **terpisah** dari **OVERSEE** (pusat kendali WIDS) yang berfungsi sebagai etalase pelanggan, portal kemitraan kasir per node, dan sistem distribusi stok voucher Wi-Fi. Pelanggan dapat melihat katalog paket, mengecek ketersediaan stok voucher pada masing-masing lokasi Wi-Fi (*node*), memesan voucher, mengunggah bukti bayar langsung di dalam *captive portal* maupun akses publik, menerima kode voucher terkunci node secara instan setelah diverifikasi otomatis oleh **Payment Gateway Simulator (OCR)**, dan mengecek sisa waktu aktif.

> **Prasyarat Ekosistem Terkait:** Sebelum menjalankan sistem secara penuh, pastikan dua proyek pendukung berikut telah diinstal dan dikonfigurasi:
> 1. **Payment Gateway Simulator (OCR):** https://github.com/yaniss-sudo/PaymentsMonitoringSederhana
> 2. **OVERSEE (Pusat WIDS, Voucher Terkunci Node & Buku Besar Master):** https://github.com/yaniss-sudo/monitoringsederhana

```text
 Pelanggan & Mitra ──► [ WIDS Shop :8080 ]  ──(127.0.0.1, Bearer GATEWAY_API_KEY)──►  [ Payment Gateway :8090 ] (Privat)
- Cek stok per Node & pesan paket                                                       • Tesseract OCR bukti transfer
- Upload bukti bayar & polling status                                                   • Validasi nominal & akun kasir
- Pendaftaran Mitra Kasir (/kasir/daftar)                                               • Anti-duplikat SHA-256
- Panel Pengelola & Kasir (/admin)  ◄───(POST /api/payment/webhook + HMAC)──────────────┘
         │
         └──────────────(server ke server, Bearer WIDS_SHOP_API_KEY)──────────────►  [ OVERSEE :8000 ] (Admin Master)
- GET  /api/shop/nodes           (sinkronisasi daftar node aktif)
- POST /api/shop/admins/login    (verifikasi akun Admin Pengelola toko)
- POST /api/shop/vouchers        (terbitkan voucher terkunci node_code)
- GET  /api/shop/vouchers/{code} (cek status & sisa waktu voucher)
- POST /api/shop/invoices        (kirim tembusan nota grosir & ritel)
```

## Pembagian Tugas & Hierarki 3 Peran Sistem

| Peran & Data | Disimpan & Dikelola di |
|---|---|
| **Admin Master WIDS**, pembuatan akun **Admin Pengelola WIDS Shop**, kode voucher terkunci node, kebijakan router ESP32, serta **Buku Besar Semua Nota** (grosir & ritel) | **OVERSEE (`:8000`)** — SQLite utama & ESP32 |
| **Admin Pengelola WIDS Shop** (login terintegrasi OVERSEE): verifikasi KYC mitra kasir (KTP & foto diri), penetapan **1 Kasir = 1 Node**, persetujuan kuota stok voucher sesuai pembayaran, dan manajemen paket | **WIDS Shop (`:8080`)** — SQLite toko |
| **Mitra Kasir** (daftar mandiri & disetujui Pengelola): pengajuan kuota stok voucher + bukti transfer, penjualan pelanggan (*walk-in* & online) pada Node miliknya dengan pemotongan stok otomatis, dan buku kas Pemasukan vs Pengeluaran | **WIDS Shop (`:8080`)** — SQLite toko |
| Verifikasi OCR bukti transfer, pengecekan akun kasir resmi, anti-duplikat SHA-256, dan *webhook* pelunasan | **Payment Gateway Simulator (`127.0.0.1:8090`)** — SQLite gateway (privat) |

WIDS Shop tidak memiliki akses langsung ke database OVERSEE maupun database Payment Gateway; seluruh komunikasi berjalan melalui API terautentikasi (`GATEWAY_API_KEY`, `GATEWAY_WEBHOOK_SECRET`, dan `WIDS_SHOP_API_KEY`).

---

## 1. Alur Operasional (B2B Stok Mitra & B2C Pelanggan)

### A. Pendaftaran Mitra Kasir & Kulakan Stok Voucher
1. **Akun Admin Pengelola:** Admin Master di **OVERSEE (`:8000`)** membuatkan akun **Admin Pengelola WIDS Shop**, yang dipakai untuk masuk ke `/admin/login` di port `8080`.
2. **Pendaftaran Mitra Kasir:** Calon mitra kasir mendaftar di `/kasir/daftar` dengan mengisi nama, NIK (16 digit), email, nomor WhatsApp, alamat, serta mengunggah foto KTP dan foto diri (*selfie*).
3. **Verifikasi & Penempatan Node (`1 Kasir = 1 Node`):** Admin Pengelola memeriksa berkas KYC di `/admin/mitra-kasir`, menyetujui akun, dan menetapkan **1 Node** khusus untuk mitra tersebut (satu Node hanya dapat dipegang oleh satu mitra kasir aktif).
4. **Request Kuota Stok Voucher:** Mitra kasir mengajukan permintaan kuota voucher per paket di `/admin/stok-voucher` disertai nominal transfer dan bukti bayar. Admin Pengelola memverifikasi pembayaran, menyesuaikan jumlah kuota voucher yang disetujui (`approved_qty`) sesuai uang yang masuk, lalu menambahkan kuota ke stok kasir (`cashier_stocks`) sekaligus mengirim tembusan **Nota Grosir** ke **OVERSEE (`:8000`)**.

### B. Transaksi Pelanggan (Cek Stok Node + Otomatis OCR + Fallback Manual)
1. **Pengecekan Stok Node & Pemesanan:** Pelanggan membuka landing page (melalui *Walled Garden* port `8080` di Wi-Fi `ESP-Router` maupun akses publik), memilih paket, lalu memilih lokasi Wi-Fi (*Node*). Sistem langsung menampilkan sisa kuota voucher pada Node tersebut dan mengunci tombol pemesanan bila stok sedang habis (`0`). Setelah diisi, WIDS Shop membuat pesanan dan mendaftarkan tagihan ke **Payment Gateway (`127.0.0.1:8090`)**.
2. **Pembayaran & Unggah Bukti Lokal:** Halaman pesanan menampilkan QRIS/rekening resmi dan formulir unggah foto struk/screenshot. Pelanggan mengunggah bukti bayar langsung di halaman pesanan.
3. **Verifikasi Otomatis OCR & Akun Kasir (`:8090`):** Backend WIDS Shop meneruskan file bukti bayar secara privat ke `POST /api/transactions/{trxId}/submit-proof` di port `8090`. Gateway memindai gambar dengan **Tesseract OCR** untuk memastikan keunikan file (`SHA-256`), kata kunci transaksi berhasil (`BERHASIL`, `SUKSES`, `LUNAS`, `QRIS`, dll.), kecocokan nominal harga paket, dan identitas penerima resmi (`GATEWAY_RECIPIENT_ACCOUNTS`).
4. **Webhook, Potong Stok & Penerbitan Voucher Terkunci Node:** Jika bukti lolos verifikasi OCR, Payment Gateway mengirim *webhook* bertanda tangan **HMAC-SHA256** ke `POST /api/payment/webhook` di WIDS Shop. Toko menandai pesanan lunas, **memotong 1 stok kuota mitra kasir pemegang Node terkait**, memanggil `POST /api/shop/vouchers` (dengan `node_code`) ke **OVERSEE (`:8000`)** untuk menerbitkan kode voucher yang terkunci pada Node tersebut, serta mengirim tembusan **Nota Ritel** ke buku besar OVERSEE.
5. **Aktivasi Internet:** Halaman pesanan pelanggan (*polling* JSON setiap 3 detik) langsung menampilkan kode voucher beserta tombol salin/login Wi-Fi.
6. **Cadangan Manual & Transaksi Tunai (*Walk-In*):** Mitra kasir atau Admin Pengelola juga dapat melayani pembelian tunai langsung (*walk-in*) maupun mengonfirmasi pembayaran manual di `/admin/pesanan` (selama sisa kuota stok paket kasir mencukupi).

> **Tahan Gangguan (Idempoten):** Bila OVERSEE sedang tidak aktif saat pelunasan diterima, status lunas tetap tersimpan dan tombol **Terbitkan ulang** tersedia di panel admin tanpa risiko menerbitkan voucher ganda karena OVERSEE mengenali `external_ref` (kode pesanan) yang sama.

---

## 2. Kebutuhan

- **PHP ^8.3** dan **Composer** (versi yang sama dengan OVERSEE)
- Ekstensi **`pdo_sqlite`**, **`fileinfo`**, dan **`curl`** (untuk komunikasi HTTP ke Gateway & OVERSEE)
- **Tesseract OCR** (`tesseract`, `tesseract-data-ind`, `tesseract-data-eng`) terpasang di server yang menjalankan Payment Gateway (`:8090`)
- **Tidak perlu Node/npm:** seluruh gaya tampilan (CSS) dan skrip tertanam langsung di proyek tanpa CDN atau font eksternal sehingga tetap tampil sempurna di dalam *captive portal* sebelum pelanggan memiliki internet.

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

# 5. Siapkan database SQLite sendiri, migrasi, storage link, dan data dummy awal
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link

# 6. Jalankan server di port 8080 (bersamaan dengan OVERSEE :8000 dan Gateway :8090)
php artisan serve --host=0.0.0.0 --port=8080
```

Pastikan pada sisi **OVERSEE (`:8000`)** juga sudah dijalankan `php artisan migrate --seed` (agar Node 1 & 2 serta akun Pengelola sinkron), pada **Payment Gateway (`127.0.0.1:8090`)** endpoint `POST /api/transactions/{trxId}/submit-proof` aktif, dan pada firmware **ESP32** port `8080` (`SHOP_PORT`) telah diizinkan di *Walled Garden*.

---

## 4. Akun & Stok Dummy Bawaan (`db:seed`)

Setelah menjalankan `php artisan migrate --seed`, tersedia data uji siap pakai di `http://localhost:8080/admin/login`:

| Peran | Email | Kata Sandi | Keterangan |
|---|---|---|---|
| **Admin Pengelola Toko** | `pengelola@shop.local` | `password123` | Sinkron dengan akun `ShopAdmin` dari seeder OVERSEE |
| **Mitra Kasir Node 1** | `kasir.lab@shop.local` | `password123` | Aktif pada **Node Lab Jaringan** (`1`), stok awal `10x` per paket |
| **Mitra Kasir Node 2** | `kasir.kantin@shop.local` | `password123` | Aktif pada **Node Kantin Utama** (`2`), stok awal `10x` per paket |

> **Peringatan Keamanan:** Ubah kata sandi seluruh akun dummy di atas (atau hapus akun dummy) sebelum menggunakan aplikasi secara publik.

---

## 5. Konfigurasi `.env`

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
| `SHOP_BANK_NAME`, `SHOP_BANK_ACCOUNT`, `SHOP_BANK_HOLDER` | Detail rekening/e-wallet resmi (samakan dengan `GATEWAY_RECIPIENT_ACCOUNTS` di `.env` port `8090`) |
| `SHOP_QRIS_IMAGE` | Nama file gambar QRIS di folder `public/` (mis. `qris.png`), kosongkan bila tidak ada |
| `SHOP_CONTACT_WA` | Nomor WhatsApp admin (format `628...`) untuk tombol bantuan alternatif |
| `SHOP_TELEGRAM_BOT_TOKEN`, `SHOP_TELEGRAM_CHAT_ID` | Token bot & Chat ID Telegram untuk notifikasi pendaftaran mitra, pengajuan stok, pesanan baru, dan bukti bayar (opsional) |

---

## 6. Mengelola Toko & Operasional Mitra

Buka `http://<IP-SERVER>:8080/admin/login` untuk masuk menggunakan akun **Admin Pengelola** (yang dibuat dari OVERSEE) maupun akun **Mitra Kasir** (yang sudah disetujui Pengelola):

- **Pesanan (`/admin/pesanan`):**
  - Mitra kasir hanya melihat dan memproses pesanan pada **Node** miliknya sendiri; Admin Pengelola dapat memantau seluruh pesanan.
  - Mendukung input penjualan tunai langsung di tempat (**Walk-In**) dan verifikasi bukti transfer manual.
  - Setiap voucher yang terbit otomatis memotong 1 kuota stok paket pada mitra kasir Node terkait dan mengirim tembusan nota ritel ke OVERSEE.
- **Stok & Request Voucher (`/admin/stok-voucher`):**
  - **Mitra Kasir:** melihat sisa kuota voucher per paket dan mengajukan permintaan stok baru disertai nominal transfer & foto bukti bayar.
  - **Admin Pengelola:** memeriksa bukti transfer, menetapkan jumlah voucher yang diberikan sesuai pembayaran yang masuk, dan menyetujui alokasi stok (otomatis mengirim nota grosir ke OVERSEE).
- **Laporan Keuangan (`/admin/keuangan`):**
  - **Mitra Kasir:** buku kas **Pemasukan** (hasil penjualan voucher) vs **Pengeluaran** (setoran kulakan kuota stok ke Admin Pengelola) beserta selisih bersih.
  - **Admin Pengelola:** rekap seluruh mitra kasir, sisa kuota masing-masing node, total setoran grosir, dan omzet ritel lapangan.
- **Mitra Kasir (`/admin/mitra-kasir` — khusus Admin Pengelola):**
  - Audit foto KTP dan foto diri (*selfie*) pendaftar mitra, persetujuan/penolakan akun, serta penempatan **1 Kasir = 1 Node**.
- **Kelola Paket (`/admin/paket` — khusus Admin Pengelola):**
  - Tambah, ubah, aktifkan/nonaktifkan, atau hapus paket internet (durasi 5 hingga 10.080 menit sesuai batas OVERSEE).

---

## 7. Referensi Rute

| Metode | URL | Fungsi |
|---|---|---|
| `GET` | `/` | Landing page dan daftar paket aktif |
| `GET` / `POST` | `/paket/{id}/pesan` | Formulir pemesanan voucher, pengecekan stok per Node & pendaftaran transaksi ke Gateway (`:8090`) |
| `GET` | `/pesanan/{kode}` | Status pesanan, QRIS/rekening, unggah bukti bayar, dan tampilan kode voucher |
| `GET` | `/pesanan/{kode}/status` | Endpoint JSON ringan untuk *fast polling* otomatis setiap 3 detik |
| `POST` | `/pesanan/{kode}/bukti` | Unggah foto bukti bayar lokal & teruskan ke endpoint OCR Payment Gateway (`:8090`) |
| `POST` | `/api/payment/webhook` | Penerima *callback* pelunasan bertanda tangan HMAC-SHA256 dari Payment Gateway (`:8090`) |
| `GET` / `POST` | `/cek` | Cek status dan sisa waktu aktif voucher |
| `GET` / `POST` | `/kasir/daftar` | Formulir pendaftaran mandiri Mitra Kasir (NIK, alamat, KTP & foto diri) |
| `GET` / `POST` | `/admin/login` | Halaman masuk Admin Pengelola (SSO OVERSEE) & Mitra Kasir |
| `GET` | `/admin/pesanan` | Manajemen pesanan pelanggan, transaksi *walk-in*, dan penerbitan voucher |
| `GET` / `POST` | `/admin/stok-voucher` | Pengajuan kuota stok voucher oleh kasir & persetujuan kuota oleh Admin Pengelola |
| `GET` | `/admin/keuangan` | Laporan buku kas Pemasukan & Pengeluaran kasir / rekap mitra pengelola |
| `GET` | `/admin/mitra-kasir` | Verifikasi KYC mitra kasir & penempatan 1 Node (khusus Admin Pengelola) |
| `GET` | `/admin/paket` | Manajemen katalog paket Wi-Fi (khusus Admin Pengelola) |

---

## 8. Pengujian

```bash
php artisan test
```

Untuk pengujian *end-to-end* alur B2B stok mitra hingga pembelian pelanggan:
1. Pastikan ketiga server berjalan bersamaan (`OVERSEE :8000`, `WIDS Shop :8080`, dan `Payment Gateway :8090`).
2. Login ke **WIDS Shop (`:8080/admin/login`)** menggunakan akun dummy `pengelola@shop.local` atau akun **Admin Pengelola** yang dibuat dari OVERSEE (`:8000`).
3. Uji alur mitra kasir baru lewat `/kasir/daftar` -> setujui lewat `/admin/mitra-kasir` -> ajukan stok di `/admin/stok-voucher`, atau langsung gunakan akun mitra dummy (`kasir.lab@shop.local`) yang sudah memiliki stok awal.
4. Buka etalase pelanggan (`/`), pilih paket dan Node yang memiliki stok (`> 0`), buat pesanan, dan unggah struk transfer valid; sistem akan memverifikasi OCR, memotong 1 stok kuota kasir, menerbitkan voucher terkunci Node dari `:8000`, serta mencatat nota grosir dan ritel ke OVERSEE.

---

## 9. Troubleshooting

| Gejala | Penyebab & Solusi |
|---|---|
| Tombol **Buat pesanan** nonaktif dengan pesan *"Stok habis di lokasi ini"* | Mitra kasir pada Node tersebut belum memiliki kuota stok (`0`) untuk paket yang dipilih. Kasir perlu mengajukan request stok di `/admin/stok-voucher` dan disetujui Admin Pengelola. |
| Akun kasir ditolak login dengan pesan menunggu verifikasi / belum ada Node | Admin Pengelola belum menyetujui pendaftar di `/admin/mitra-kasir` atau belum memilihkan lokasi Node untuk kasir tersebut. |
| Admin Pengelola gagal login di `/admin/login` | Pastikan akun sudah dibuat dari dasbor **OVERSEE (`:8000/shop-admins`)**, server OVERSEE sedang berjalan, dan `WIDS_SHOP_API_KEY` di kedua `.env` identik. |
| Bukti bayar selalu ditolak dengan *"Penerima pada bukti transfer tidak cocok dengan akun kasir resmi"* | Pastikan nama merchant QRIS atau nomor rekening yang tertera di struk sudah ditambahkan ke `GATEWAY_RECIPIENT_ACCOUNTS` di `.env` proyek ketiga (`:8090`). |
| Bukti bayar ditolak dengan *"Bukti pembayaran ini sudah pernah digunakan"* | Sistem menolak foto struk identik (hash `SHA-256` sama) untuk mencegah penggunaan ulang bukti transfer. Gunakan bukti transaksi baru. |
| Muncul *"Server WIDS tidak dapat dihubungi"* saat penerbitan voucher | Server OVERSEE (`:8000`) belum dijalankan atau `WIDS_API_URL` salah. Jalankan OVERSEE lalu klik **Terbitkan ulang** di panel admin. |
| Foto KTP, selfie, atau bukti transfer gagal tampil di panel admin | Jalankan `php artisan storage:link` dan pastikan folder `storage/app/public` dapat ditulis oleh server. |
| Pelanggan tidak bisa membuka toko dari Wi-Fi `ESP-Router` | Port `8080` (`SHOP_PORT`) belum diizinkan pada *Walled Garden* firmware ESP32, atau terblokir firewall laptop (`firewalld`/`ufw`). |
| `attempt to write a readonly database` | Beri izin tulis pada folder database dan storage: `chmod -R ug+rw database storage bootstrap/cache`. |
| Waktu berakhir voucher bergeser beberapa jam | Samakan `APP_TIMEZONE=Asia/Jakarta` di `.env` WIDS Shop, Payment Gateway, dan OVERSEE. |

---

## 10. Keamanan & Batasan

- **Keamanan Aplikasi:**
  - `WIDS_SHOP_API_KEY`, `GATEWAY_API_KEY`, dan `GATEWAY_WEBHOOK_SECRET` hanya dipakai dalam komunikasi *server-to-server* dan tidak pernah dikirim ke browser pelanggan.
  - Server Payment Gateway (`127.0.0.1:8090`) terisolasi di jaringan lokal (`localhost`) tanpa perlu diekspos ke internet publik.
  - Verifikasi *webhook* dari Payment Gateway dilindungi tanda tangan kriptografi **HMAC-SHA256** (`hash_equals`) untuk mencegah pemalsuan status lunas.
  - Isolasi operasional per Node memastikan kasir hanya dapat melayani pesanan dan memotong stok pada **1 Node** tempat ia ditugaskan, dan voucher yang terbit tidak dapat digunakan di Node lain.
  - Unggahan dokumen KYC mitra kasir dan bukti bayar pelanggan divalidasi ketat (hanya gambar `jpg`, `jpeg`, `png`, `webp` maksimal 4 MB), diperiksa keunikan hash `SHA-256`, dipindai OCR, dan dibatasi *rate limiter*.
  - Login admin/kasir dibatasi 5 percobaan/menit dan pendaftaran kasir dibatasi 5 permintaan/menit per IP.
- **Batasan & Catatan Operasional:**
  - Akurasi pembacaan Tesseract OCR bergantung pada ketajaman gambar struk/screenshot yang diunggah; apabila pelanggan mengunggah foto buram yang gagal terbaca otomatis, mitra kasir atau pengelola tetap dapat memverifikasi dan menyetujuinya secara manual lewat panel `/admin/pesanan`.
  - Akses pelanggan dari dalam jaringan Wi-Fi `ESP-Router` menggunakan HTTP lokal (`:8080` dan `:8000`) karena *Walled Garden* ESP32 menyaring paket berdasarkan IP dan port tujuan.
  - Sebelum digunakan secara publik di internet (misalnya lewat *reverse proxy* atau Cloudflare Tunnel), atur `APP_ENV=production` dan `APP_DEBUG=false`.
