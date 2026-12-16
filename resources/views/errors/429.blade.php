<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>429 — Terlalu Banyak Permintaan | AXEN</title>
    <link rel="stylesheet" href="{{ asset('css/error-429.css') }}">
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
            <div class="timer-orb">
                <div class="countdown-num" id="countdownTimer">60s</div>
                <div class="countdown-label">JEDA SISTEM</div>
                <span class="floating-pill">RATE LIMIT</span>
            </div>
        </div>

        <div class="content-side">
            <div class="badge">JEDA KEAMANAN · AXEN WI-FI</div>
            <div class="code">429</div>
            <h1 class="title">Terlalu Banyak Permintaan</h1>
            <p class="message">
                Anda mengirim permintaan terlalu cepat. Tunggu jeda waktu selesai sebelum mengirim ulang.
            </p>

            <div class="actions">
                <a href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}" class="btn btn-dark">COBA LAGI</a>
                <a href="{{ url('/') }}" class="btn btn-outline">KE BERANDA</a>
            </div>
        </div>
    </main>

    <script src="{{ asset('js/error-429.js') }}"></script>
</body>
</html>
