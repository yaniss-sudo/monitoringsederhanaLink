<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin') — Panel WIDS</title>
    <script>
        if (localStorage.getItem('wids_admin_theme') === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
        }
    </script>
    <style>
        :root {
            --bg: #D9D9D9;
            --surface: #E4E4E4;
            --surface-alt: #CFCFCF;
            --input-bg: #ECECEC;
            --border: #B8B8B8;
            --text: #18181B;
            --muted: #4B5563;
            --primary: #1F2937;
            --primary-hover: #111827;
            --primary-text: #F3F4F6;
            --accent: #2563EB;
            --danger: #DC2626;
            --danger-hover: #B91C1C;

            --success-bg: #D1E7DD;
            --success-text: #0F5132;
            --success-border: #A3CFBB;
            --error-bg: #F8D7DA;
            --error-text: #842029;
            --error-border: #F1AEB5;

            --pending-bg: #FDE68A;
            --pending-text: #78350F;
            --paid-bg: #BBF7D0;
            --paid-text: #14532D;
            --rejected-bg: #FECACA;
            --rejected-text: #7F1D1D;
        }

        [data-theme="dark"] {
            --bg: #141416;
            --surface: #1E1E22;
            --surface-alt: #27272C;
            --input-bg: #18181B;
            --border: #323238;
            --text: #D9D9D9;
            --muted: #9CA3AF;
            --primary: #D9D9D9;
            --primary-hover: #C4C4C4;
            --primary-text: #141416;
            --accent: #60A5FA;
            --danger: #EF4444;
            --danger-hover: #DC2626;

            --success-bg: #132A1E;
            --success-text: #86EFAC;
            --success-border: #1E4631;
            --error-bg: #2D1618;
            --error-text: #FCA5A5;
            --error-border: #522226;

            --pending-bg: #33270E;
            --pending-text: #FCD34D;
            --paid-bg: #132E1F;
            --paid-text: #86EFAC;
            --rejected-bg: #351719;
            --rejected-text: #FCA5A5;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.5;
            font-size: 0.95rem;
        }

        /* Navbar Admin */
        .admin-nav {
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 20;
        }

        .admin-nav-inner {
            max-width: 1140px;
            margin: 0 auto;
            padding: 0 20px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .admin-brand {
            font-weight: 700;
            font-size: 1rem;
            color: var(--text);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .admin-badge {
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            background: var(--surface-alt);
            color: var(--text);
            padding: 2px 8px;
            border-radius: 999px;
            border: 1px solid var(--border);
        }

        .admin-links {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .admin-link {
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            color: var(--muted);
            padding: 7px 12px;
            border-radius: 8px;
            transition: background 0.15s ease, color 0.15s ease;
        }

        .admin-link:hover {
            color: var(--text);
            background: var(--surface-alt);
        }

        .admin-link.active {
            color: var(--text);
            background: var(--surface-alt);
            font-weight: 600;
        }

        .admin-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .btn-store {
            font-size: 0.85rem;
            color: var(--muted);
            text-decoration: none;
        }

        .btn-store:hover {
            color: var(--text);
            text-decoration: underline;
        }

        .btn-theme {
            background: var(--surface-alt);
            border: 1px solid var(--border);
            color: var(--text);
            font-size: 0.82rem;
            font-weight: 500;
            padding: 6px 11px;
            border-radius: 8px;
            cursor: pointer;
        }

        .btn-theme:hover {
            border-color: var(--muted);
        }

        .btn-logout {
            background: transparent;
            border: 1px solid var(--border);
            color: var(--danger);
            font-size: 0.85rem;
            font-weight: 500;
            padding: 6px 12px;
            border-radius: 8px;
            cursor: pointer;
        }

        .btn-logout:hover {
            background: var(--error-bg);
            border-color: var(--error-border);
        }

        /* Layout Utama */
        .admin-main {
            max-width: 1140px;
            margin: 0 auto;
            padding: 28px 20px 56px;
        }

        .page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 18px;
        }

        .page-header h1 {
            margin: 0;
            font-size: 1.45rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Flash Alert */
        .flash {
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 0.9rem;
            margin-bottom: 20px;
        }

        .flash-success {
            background: var(--success-bg);
            color: var(--success-text);
            border: 1px solid var(--success-border);
        }

        .flash-error {
            background: var(--error-bg);
            color: var(--error-text);
            border: 1px solid var(--error-border);
        }

        /* Card & Typography */
        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 20px;
        }

        .card h2 {
            margin: 0 0 16px;
            font-size: 1.05rem;
            font-weight: 600;
        }

        .muted {
            color: var(--muted);
            font-size: 0.84rem;
        }

        .err {
            color: var(--danger);
            font-size: 0.85rem;
            margin-top: 8px;
        }

        .row {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }

        /* Filter Tabs */
        .tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin: 0 0 18px;
        }

        .tabs a {
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--muted);
            background: var(--surface);
            border: 1px solid var(--border);
            padding: 6px 14px;
            border-radius: 999px;
        }

        .tabs a:hover {
            color: var(--text);
            background: var(--surface-alt);
        }

        .tabs a.on {
            background: var(--primary);
            color: var(--primary-text);
            border-color: var(--primary);
            font-weight: 600;
        }

        /* Status Badges */
        .badge {
            display: inline-block;
            font-size: 0.76rem;
            font-weight: 600;
            padding: 3px 9px;
            border-radius: 999px;
            background: var(--surface-alt);
            color: var(--text);
        }

        .badge.pending {
            background: var(--pending-bg);
            color: var(--pending-text);
        }

        .badge.paid {
            background: var(--paid-bg);
            color: var(--paid-text);
        }

        .badge.rejected {
            background: var(--rejected-bg);
            color: var(--rejected-text);
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--primary-text);
            background: var(--primary);
            border: 1px solid var(--primary);
            padding: 9px 16px;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
        }

        .btn:hover {
            background: var(--primary-hover);
            border-color: var(--primary-hover);
        }

        .btn.small {
            font-size: 0.8rem;
            padding: 6px 11px;
            border-radius: 7px;
        }

        .btn.bad {
            background: var(--danger);
            border-color: var(--danger);
            color: #ffffff;
        }

        .btn.bad:hover {
            background: var(--danger-hover);
            border-color: var(--danger-hover);
        }

        .btn.ghost {
            background: var(--surface-alt);
            color: var(--text);
            border-color: var(--border);
        }

        .btn.ghost:hover {
            border-color: var(--muted);
        }

        /* Table */
        .table-scroll {
            padding: 0;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        th {
            font-size: 0.78rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--muted);
            background: var(--surface-alt);
            padding: 12px 16px;
            border-bottom: 1px solid var(--border);
        }

        td {
            padding: 14px 16px;
            border-bottom: 1px solid var(--border);
            vertical-align: top;
            font-size: 0.9rem;
        }

        tr:last-child td {
            border-bottom: none;
        }

        tbody tr:hover {
            background: var(--surface-alt);
        }

        /* Form Elements */
        .grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-bottom: 12px;
        }

        label {
            display: block;
            font-size: 0.82rem;
            font-weight: 500;
            color: var(--muted);
            margin-bottom: 5px;
        }

        input[type="text"],
        input[type="number"],
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 9px 12px;
            font-size: 0.9rem;
            color: var(--text);
            background: var(--input-bg);
            border: 1px solid var(--border);
            border-radius: 8px;
        }

        input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.2);
        }

        /* Laravel Pagination */
        nav[role="navigation"] {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            font-size: 0.85rem;
            color: var(--muted);
        }

        nav[role="navigation"] svg {
            width: 16px;
            height: 16px;
            vertical-align: middle;
        }

        nav[role="navigation"] a,
        nav[role="navigation"] span[aria-current="page"] > span,
        nav[role="navigation"] span[aria-disabled="true"] > span {
            display: inline-flex;
            align-items: center;
            padding: 6px 11px;
            border: 1px solid var(--border);
            border-radius: 7px;
            background: var(--surface);
            color: var(--text);
            text-decoration: none;
            margin: 0 2px;
        }

        nav[role="navigation"] span[aria-current="page"] > span {
            background: var(--primary);
            color: var(--primary-text);
            border-color: var(--primary);
        }

        @media (max-width: 768px) {
            .grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 640px) {
            .admin-nav-inner {
                height: auto;
                padding: 12px 16px;
                flex-wrap: wrap;
            }
            .admin-links {
                order: 3;
                width: 100%;
                border-top: 1px solid var(--border);
                padding-top: 8px;
            }
            .grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
    @stack('styles')
</head>
<body>
    <header class="admin-nav">
        <div class="admin-nav-inner">
            <div style="display:flex;align-items:center;gap:20px;">
                <a href="{{ route('admin.orders') }}" class="admin-brand">
                    <span>WIDS Shop</span>
                    <span class="admin-badge">Admin</span>
                </a>

                <nav class="admin-links">
                    <a href="{{ route('admin.orders') }}"
                       class="admin-link {{ request()->routeIs('admin.orders*') ? 'active' : '' }}">
                        Pesanan
                    </a>
                    <a href="{{ route('admin.packages') }}"
                       class="admin-link {{ request()->routeIs('admin.packages*') ? 'active' : '' }}">
                        Paket
                    </a>
                </nav>
            </div>

            <div class="admin-actions">
                <button type="button" class="btn-theme" id="theme-toggle" onclick="toggleTheme()">Mode Gelap</button>
                <a href="{{ route('landing') }}" target="_blank" class="btn-store">Lihat Toko &nearr;</a>
                <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                    @csrf
                    <button type="submit" class="btn-logout">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <main class="admin-main">
        @if (session('success'))
            <div class="flash flash-success">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="flash flash-error">{{ session('error') }}</div>
        @endif

        @yield('content')
    </main>

    <script>
        function syncThemeButton() {
            const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
            const btn = document.getElementById('theme-toggle');
            if (btn) btn.textContent = isDark ? 'Mode Matte' : 'Mode Gelap';
        }

        function toggleTheme() {
            const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
            if (isDark) {
                document.documentElement.removeAttribute('data-theme');
                localStorage.setItem('wids_admin_theme', 'matte');
            } else {
                document.documentElement.setAttribute('data-theme', 'dark');
                localStorage.setItem('wids_admin_theme', 'dark');
            }
            syncThemeButton();
        }

        syncThemeButton();
    </script>
    @stack('scripts')
</body>
</html>
