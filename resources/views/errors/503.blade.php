<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>503 — Pemeliharaan Sistem | AXEN</title>
    <link rel="stylesheet" href="{{ asset('css/error-503.css') }}">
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

        <div class="status-indicator">
            <span class="status-dot"></span>
            <span>MAINTENANCE</span>
        </div>
    </header>

    <main class="hero">
        <div class="visual-side">
            <div class="orb-ring"></div>
            <div class="maint-orb">
                <svg width="84" height="84" viewBox="0 0 24 24" fill="none" stroke="#f4a261" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
                </svg>
                <span class="floating-pill">MAINTENANCE</span>
            </div>
        </div>

        <div class="content-side">
            <div class="badge">PEMBARUAN LAYANAN · AXEN WI-FI</div>
            <div class="code">503</div>
            <h1 class="title">Layanan Sedang Pemeliharaan</h1>
            <p class="message">
                Sistem AXEN sedang diperbarui untuk meningkatkan kualitas koneksi. Silakan muat ulang dalam beberapa menit.
            </p>

            <div class="actions">
                <button type="button" onclick="window.location.reload()" class="btn btn-dark">PERIKSA KEMBALI</button>
            </div>
        </div>
    </main>

    <script src="{{ asset('js/error-503.js') }}"></script>
</body>
</html>
