<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 — Akses Ditolak | AXEN</title>
    <link rel="stylesheet" href="{{ asset('css/error-403.css') }}">
</head>
<body>
    <canvas id="signalCanvas"></canvas>

    <header class="topbar">
        <a href="{{ url('/') }}" class="logo">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                <path d="M5 12.55a11 11 0 0 1 14.08 0"/>
                <path d="M1.42 9a16 16 0 0 1 21.16 0"/>
                <path d="M8.53 16.11a6 6 0 0 1 6.95 0"/>
                <line x1="12" y1="20" x2="12.01" y2="20"/>
            </svg>
            <span>AXEN</span>
        </a>

        <nav class="nav-links">
            <a href="{{ url('/') }}">PAKET</a>
            <a href="{{ url('/') }}">CEK SISA WAKTU</a>
        </nav>
    </header>

    <main class="hero">
        <div class="visual-side">
            <div class="orb-ring"></div>
            <div class="shield-orb">
                <svg width="84" height="84" viewBox="0 0 24 24" fill="none" stroke="#f4a261" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="11" width="18" height="11" rx="3" ry="3"/>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    <circle cx="12" cy="16" r="1.5" fill="#f4a261"/>
                </svg>
                <span class="floating-pill">RESTRICTED</span>
            </div>
        </div>

        <div class="content-side">
            <div class="badge">AKSES TERBATAS · AXEN WI-FI</div>
            <div class="code">403</div>
            <h1 class="title">Akses Ditolak</h1>
            <p class="message">
                {{ $exception->getMessage() ?: 'Hanya kasir atau admin yang dapat mengakses halaman ini.' }}
            </p>

            <div class="actions">
                <a href="{{ url('/') }}" class="btn btn-dark">KE BERANDA</a>
                <a href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}" class="btn btn-outline">KEMBALI</a>
            </div>
        </div>
    </main>

    <script src="{{ asset('js/error-403.js') }}"></script>
</body>
</html>
