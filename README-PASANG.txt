AXEN - tema oranye-hitam + hero 3D

Cara pasang (timpa ke proyek Laravel):
1. Salin folder resources/ dan public/ ke root proyek (gabungkan, jangan hapus css/js lama).
2. Font Sary Soft: unduh dari Font Squirrel, ubah nama file TTF-nya jadi SarySoft-Regular.ttf,
   taruh di public/fonts/. Sebelum itu, tampilan memakai Montserrat sebagai cadangan.
3. Hard refresh browser (Ctrl+F5).

File baru : public/css/axen-theme.css, public/js/axen-theme.js, public/js/hero3d.js,
            public/js/vendor/three/*, public/fonts/Montserrat-latin-variable.woff2
File diubah: layouts/shop, layouts/admin, admin/login, landing (.blade.php)
CSS/JS lamamu tidak disentuh; tema dimuat paling akhir.
