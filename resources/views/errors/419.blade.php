<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>419 — Sesi Kedaluwarsa | AXEN</title>
    <link rel="stylesheet" href="{{ asset('css/error-419.css') }}">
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
            <div class="session-orb">
                <svg width="84" height="84" viewBox="0 0 24 24" fill="none" stroke="#f4a261" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9"/>
                    <polyline points="12 7 12 12 15 15"/>
                </svg>
                <span class="floating-pill">SESSION EXPIRED</span>
            </div>
        </div>

        <div class="content-side">
            <div class="badge">TOKEN KEAMANAN · AXEN WI-FI</div>
            <div class="code">419</div>
            <h1 class="title">Sesi Halaman Kedaluwarsa</h1>
            <p class="message">
                Formulir terlalu lama dibuka tanpa aktivitas. Muat ulang halaman untuk memperbarui sesi dan kirim ulang data Anda.
            </p>

            <div class="actions">
                <button type="button" onclick="window.location.reload()" class="btn btn-dark">MUAT ULANG</button>
                <a href="{{ url('/') }}" class="btn btn-outline">KE BERANDA</a>
            </div>
        </div>
    </main>

    <script src="{{ asset('js/error-419.js') }}"></script>
</body>
</html>
