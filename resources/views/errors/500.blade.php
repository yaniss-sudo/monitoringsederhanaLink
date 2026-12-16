<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>500 — Gangguan Server | AXEN</title>
    <link rel="stylesheet" href="{{ asset('css/error-500.css') }}">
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
            <div class="server-orb">
                <svg width="84" height="84" viewBox="0 0 24 24" fill="none" stroke="#f4a261" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="2" y="3" width="20" height="7" rx="2" ry="2"/>
                    <rect x="2" y="14" width="20" height="7" rx="2" ry="2"/>
                    <line x1="6" y1="6.5" x2="6.01" y2="6.5"/>
                    <line x1="6" y1="17.5" x2="6.01" y2="17.5"/>
                </svg>
                <span class="floating-pill">SERVER ERROR</span>
            </div>
        </div>

        <div class="content-side">
            <div class="badge">GANGGUAN SISTEM · AXEN WI-FI</div>
            <div class="code">500</div>
            <h1 class="title">Terjadi Kesalahan Internal</h1>
            <p class="message">
                Server mengalami kendala saat memproses permintaan Anda. Silakan coba kembali beberapa saat lagi.
            </p>

            <div class="actions">
                <button type="button" onclick="window.location.reload()" class="btn btn-dark">COBA LAGI</button>
                <a href="{{ url('/') }}" class="btn btn-outline">KE BERANDA</a>
            </div>
        </div>
    </main>

    <script src="{{ asset('js/error-500.js') }}"></script>
</body>
</html>
