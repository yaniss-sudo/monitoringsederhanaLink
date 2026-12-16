<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 — Halaman Tidak Ditemukan | AXEN</title>
    <link rel="stylesheet" href="{{ asset('css/error-404.css') }}">
</head>
<body>
    <canvas id="rippleCanvas"></canvas>

    <div class="card">
        <div class="brand">
            <span>AXEN WI-FI</span>
        </div>

        <div class="code">404</div>
        <div class="title">Halaman Tidak Ditemukan</div>
        <p class="message">Tautan yang Anda tuju tidak tersedia atau sudah dipindahkan.</p>

        <div class="actions">
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}" class="btn btn-secondary">
                KEMBALI
            </a>
            <a href="{{ url('/') }}" class="btn btn-primary">
                PILIH PAKET
            </a>
        </div>
    </div>

    <script src="{{ asset('js/error-404.js') }}"></script>
</body>
</html>
