<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('shop.name'))</title>
    @yield('head')
    {{-- Semua gaya & JS ditanam inline agar tetap berjalan di captive portal tanpa akses internet luar --}}
    <style>
        :root {
            --bg: #0E1015;
            --glass: rgba(255, 255, 255, 0.05);
            --glass-hover: rgba(255, 255, 255, 0.075);
            --glass-soft: rgba(0, 0, 0, 0.28);
            --border: rgba(255, 255, 255, 0.10);
            --border-shine: rgba(255, 255, 255, 0.20);
            --text: #F3F4F6;
            --muted: #9CA3AF;
            --accent: #3B82F6;
            --accent-soft: rgba(59, 130, 246, 0.18);
            --accent-text: #93C5FD;
            --ok: #6EE7B7;
            --ok-bg: rgba(16, 185, 129, 0.16);
            --ok-border: rgba(52, 211, 153, 0.35);
            --warn: #FCD34D;
            --warn-bg: rgba(245, 158, 11, 0.16);
            --warn-border: rgba(251, 191, 36, 0.35);
            --bad: #FDA4AF;
            --bad-bg: rgba(244, 63, 94, 0.16);
            --bad-border: rgba(251, 113, 133, 0.35);
            --radius: 16px;
        }

        * { box-sizing: border-box; }
        html { -webkit-text-size-adjust: 100%; scroll-behavior: smooth; }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background: var(--bg);
            color: var(--text);
            font: 15.5px/1.55 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            overflow-x: hidden;
        }

        /* Ambient Orbs Global */
        .ambient-bg {
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 0;
            overflow: hidden;
        }

        .ambient-orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(85px);
        }

        .orb-1 {
            width: 380px;
            height: 380px;
            top: -110px;
            left: -90px;
            background: rgba(59, 130, 246, 0.20);
        }

        .orb-2 {
            width: 340px;
            height: 340px;
            bottom: -90px;
            right: -70px;
            background: rgba(20, 184, 166, 0.16);
        }

        .orb-3 {
            width: 260px;
            height: 260px;
            top: 42%;
            left: 55%;
            background: rgba(99, 102, 241, 0.10);
        }

        a { color: var(--accent-text); }

        .wrap {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 960px;
            margin: 0 auto;
            padding: 0 18px;
        }

        /* Sticky Glass Navbar */
        header.top {
            position: sticky;
            top: 0;
            z-index: 30;
            background: rgba(14, 16, 21, 0.72);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border-bottom: 1px solid var(--border);
        }

        header.top .wrap {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            min-height: 62px;
            flex-wrap: wrap;
            padding-top: 8px;
            padding-bottom: 8px;
        }

        .brand {
            font-weight: 800;
            text-decoration: none;
            color: var(--text);
            font-size: 1.08rem;
            letter-spacing: -0.01em;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .brand-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #38BDF8;
            box-shadow: 0 0 10px #38BDF8;
        }

        .top-nav {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        .top-nav a {
            text-decoration: none;
            font-weight: 500;
            font-size: 0.9rem;
            color: var(--muted);
            padding: 7px 12px;
            border-radius: 9px;
            transition: background 0.15s ease, color 0.15s ease;
        }

        .top-nav a:hover,
        .top-nav a.active {
            color: var(--text);
            background: rgba(255, 255, 255, 0.08);
        }

        /* Main & Footer */
        main {
            position: relative;
            z-index: 1;
            flex: 1;
            padding: 30px 0 56px;
        }

        footer {
            position: relative;
            z-index: 1;
            border-top: 1px solid var(--border);
            background: rgba(14, 16, 21, 0.65);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            padding: 18px 0;
            color: var(--muted);
            font-size: 0.88rem;
        }

        /* Typography & Layout */
        h1 { font-size: 1.65rem; font-weight: 800; line-height: 1.25; margin: 0 0 8px; letter-spacing: -0.015em; }
        h2 { font-size: 1.18rem; font-weight: 700; margin: 0 0 12px; }
        p { margin: 0 0 12px; }
        .muted { color: var(--muted); }
        .row { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }

        /* Glass Card dengan refleksi tepi & sorotan kursor */
        .card {
            position: relative;
            background: var(--glass);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border: 1px solid var(--border);
            border-top-color: var(--border-shine);
            border-left-color: rgba(255, 255, 255, 0.14);
            border-radius: var(--radius);
            padding: 22px;
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.30);
            transition: transform 0.18s ease, border-color 0.18s ease, background 0.18s ease;
        }

        .card.interactive:hover {
            transform: translateY(-2px);
            border-color: rgba(255, 255, 255, 0.22);
            background: radial-gradient(
                320px circle at var(--mx, 50%) var(--my, 50%),
                rgba(255, 255, 255, 0.08),
                var(--glass) 70%
            );
        }

        .grid {
            display: grid;
            gap: 16px;
            grid-template-columns: repeat(auto-fill, minmax(235px, 1fr));
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.88), rgba(37, 99, 235, 0.88));
            color: #FFFFFF;
            border: 1px solid rgba(255, 255, 255, 0.22);
            border-radius: 10px;
            padding: 10px 18px;
            font: inherit;
            font-size: 0.92rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            min-height: 42px;
            box-shadow: 0 6px 18px rgba(37, 99, 235, 0.25);
            transition: transform 0.1s ease, filter 0.15s ease, background 0.15s ease;
        }

        .btn:hover { filter: brightness(1.08); }
        .btn:active { transform: scale(0.99); }
        .btn:disabled { opacity: 0.65; cursor: not-allowed; }

        .btn.ghost {
            background: rgba(255, 255, 255, 0.06);
            color: var(--text);
            border: 1px solid var(--border);
            box-shadow: none;
        }

        .btn.ghost:hover {
            background: rgba(255, 255, 255, 0.11);
            border-color: rgba(255, 255, 255, 0.22);
            filter: none;
        }

        .btn.small {
            padding: 6px 12px;
            min-height: 34px;
            font-size: 0.84rem;
            border-radius: 8px;
        }

        .btn.block { display: flex; width: 100%; }

        /* Inputs */
        label {
            display: block;
            font-size: 0.85rem;
            font-weight: 500;
            color: #D1D5DB;
            margin: 14px 0 6px;
        }

        label:first-of-type { margin-top: 0; }

        input[type=text],
        input[type=tel],
        input[type=email],
        input[type=password],
        input[type=number],
        input[type=search] {
            width: 100%;
            padding: 11px 14px;
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 10px;
            background: var(--glass-soft);
            color: #F9FAFB;
            font: inherit;
            transition: border-color 0.15s ease, box-shadow 0.15s ease, background 0.15s ease;
        }

        input::placeholder { color: #6B7280; }

        input:focus {
            outline: none;
            background: rgba(0, 0, 0, 0.42);
            border-color: rgba(96, 165, 250, 0.75);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.22);
        }

        .err { color: var(--bad); font-size: 0.85rem; margin-top: 6px; }

        /* Flash & Badges */
        .flash {
            padding: 12px 16px;
            border-radius: 12px;
            margin-bottom: 18px;
            font-size: 0.9rem;
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
        }

        .flash.ok { background: var(--ok-bg); color: var(--ok); border: 1px solid var(--ok-border); }
        .flash.bad { background: var(--bad-bg); color: var(--bad); border: 1px solid var(--bad-border); }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 11px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 600;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid var(--border);
            color: var(--text);
        }

        .badge::before {
            content: "";
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: currentColor;
        }

        .badge.pending { background: var(--warn-bg); border-color: var(--warn-border); color: var(--warn); }
        .badge.paid, .badge.active { background: var(--ok-bg); border-color: var(--ok-border); color: var(--ok); }
        .badge.rejected, .badge.expired { background: var(--bad-bg); border-color: var(--bad-border); color: var(--bad); }
        .badge.unused { background: rgba(56, 189, 248, 0.16); border-color: rgba(56, 189, 248, 0.35); color: #7DD3FC; }

        .price {
            font-size: 1.55rem;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            color: #F9FAFB;
            letter-spacing: -0.02em;
        }

        .code {
            font: 800 1.85rem/1.2 ui-monospace, SFMono-Regular, Menlo, monospace;
            letter-spacing: 0.14em;
            text-align: center;
            background: rgba(0, 0, 0, 0.36);
            border: 1px solid rgba(255, 255, 255, 0.16);
            border-radius: 12px;
            padding: 16px;
            color: #F9FAFB;
            word-break: break-all;
        }

        /* Toast Notification */
        .glass-toast {
            position: fixed;
            bottom: 22px;
            left: 50%;
            transform: translateX(-50%) translateY(20px);
            background: rgba(20, 24, 34, 0.88);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.18);
            color: #F3F4F6;
            padding: 10px 18px;
            border-radius: 999px;
            font-size: 0.88rem;
            font-weight: 600;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.45);
            opacity: 0;
            pointer-events: none;
            z-index: 100;
            transition: opacity 0.2s ease, transform 0.2s ease;
        }

        .glass-toast.show {
            opacity: 1;
            transform: translateX(-50%) translateY(0);
        }
    </style>
    @stack('styles')
</head>
<body>
<div class="ambient-bg" aria-hidden="true">
    <div class="ambient-orb orb-1"></div>
    <div class="ambient-orb orb-2"></div>
    <div class="ambient-orb orb-3"></div>
</div>

<header class="top">
    <div class="wrap">
        <a class="brand" href="{{ route('landing') }}">
            <span class="brand-dot" aria-hidden="true"></span>
            <span>{{ config('shop.name') }}</span>
        </a>
        <nav class="top-nav">
            <a href="{{ route('landing') }}#paket">Paket</a>
            <a href="{{ route('check.form') }}" class="{{ request()->routeIs('check.*') ? 'active' : '' }}">Cek sisa waktu</a>
            @auth
                <a href="{{ route('admin.orders') }}">Panel Admin &nearr;</a>
            @endauth
        </nav>
    </div>
</header>

<main>
    <div class="wrap">
        @if (session('success'))<div class="flash ok" role="status">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="flash bad" role="alert">{{ session('error') }}</div>@endif
        @yield('content')
    </div>
</main>

<footer>
    <div class="wrap">
        {{ config('shop.name') }}@if (config('shop.location')) &middot; {{ config('shop.location') }}@endif
    </div>
</footer>

<div id="glass-toast" class="glass-toast" role="status" aria-live="polite"></div>

<script>
    // Global Toast Helper
    window.showToast = function (msg) {
        var el = document.getElementById('glass-toast');
        if (!el) return;
        el.textContent = msg;
        el.classList.add('show');
        clearTimeout(window._toastTimer);
        window._toastTimer = setTimeout(function () {
            el.classList.remove('show');
        }, 2200);
    };

    // Global Copy Helper
    window.copyText = function (text, successMsg) {
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(function () {
                window.showToast(successMsg || 'Tersalin ✓');
            });
        } else {
            var ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try {
                document.execCommand('copy');
                window.showToast(successMsg || 'Tersalin ✓');
            } catch (e) {}
            document.body.removeChild(ta);
        }
    };

    // Efek sorotan cahaya mengikuti kursor pada kartu kaca
    document.addEventListener('mousemove', function (e) {
        var card = e.target.closest('.card.interactive');
        if (!card) return;
        var rect = card.getBoundingClientRect();
        card.style.setProperty('--mx', (e.clientX - rect.left) + 'px');
        card.style.setProperty('--my', (e.clientY - rect.top) + 'px');
    });
</script>
@stack('scripts')
</body>
</html>
