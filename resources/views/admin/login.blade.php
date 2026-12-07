<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Admin — WIDS Shop</title>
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
            --error-bg: #F8D7DA;
            --error-text: #842029;
            --error-border: #F1AEB5;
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
            --error-bg: #2D1618;
            --error-text: #FCA5A5;
            --error-border: #522226;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 16px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
        }

        .theme-corner {
            position: fixed;
            top: 16px;
            right: 16px;
            background: var(--surface);
            border: 1px solid var(--border);
            color: var(--text);
            font-size: 0.82rem;
            font-weight: 500;
            padding: 6px 12px;
            border-radius: 8px;
            cursor: pointer;
        }

        .login-card {
            width: 100%;
            max-width: 390px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 32px 28px;
        }

        .login-header {
            text-align: center;
            margin-bottom: 24px;
        }

        .login-icon {
            width: 44px;
            height: 44px;
            margin: 0 auto 12px;
            background: var(--surface-alt);
            color: var(--text);
            border: 1px solid var(--border);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-header h1 {
            font-size: 1.35rem;
            font-weight: 700;
            margin: 0 0 6px;
        }

        .login-header p {
            font-size: 0.875rem;
            color: var(--muted);
            margin: 0;
        }

        .login-alert {
            background: var(--error-bg);
            border: 1px solid var(--error-border);
            color: var(--error-text);
            font-size: 0.85rem;
            padding: 10px 12px;
            border-radius: 8px;
            margin-bottom: 18px;
        }

        .login-group {
            margin-bottom: 16px;
        }

        .login-group label {
            display: block;
            font-size: 0.85rem;
            font-weight: 500;
            color: var(--muted);
            margin-bottom: 6px;
        }

        .login-input-wrap {
            position: relative;
        }

        .login-input {
            width: 100%;
            padding: 10px 14px;
            font-size: 0.95rem;
            color: var(--text);
            background: var(--input-bg);
            border: 1px solid var(--border);
            border-radius: 8px;
        }

        .login-input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.2);
        }

        .login-input.has-toggle {
            padding-right: 42px;
        }

        .toggle-pwd {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            padding: 4px;
            cursor: pointer;
            color: var(--muted);
            display: flex;
            align-items: center;
        }

        .toggle-pwd:hover {
            color: var(--text);
        }

        .login-btn {
            width: 100%;
            margin-top: 6px;
            padding: 11px 16px;
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--primary-text);
            background: var(--primary);
            border: none;
            border-radius: 8px;
            cursor: pointer;
        }

        .login-btn:hover {
            background: var(--primary-hover);
        }

        .login-footer {
            text-align: center;
            margin-top: 18px;
        }

        .login-footer a {
            font-size: 0.85rem;
            color: var(--muted);
            text-decoration: none;
        }

        .login-footer a:hover {
            color: var(--text);
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <button type="button" class="theme-corner" id="theme-toggle" onclick="toggleTheme()">Mode Gelap</button>

    <div class="login-card">
        <div class="login-header">
            <div class="login-icon" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
            </div>
            <h1>Masuk Admin</h1>
            <p>Kelola pesanan dan paket voucher WIDS</p>
        </div>

        @if ($errors->any())
            <div class="login-alert" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}">
            @csrf

            <div class="login-group">
                <label for="email">Email</label>
                <input
                    id="email"
                    class="login-input"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    placeholder="admin@domain.com"
                    autocomplete="username"
                    autofocus
                    required
                >
            </div>

            <div class="login-group">
                <label for="password">Kata sandi</label>
                <div class="login-input-wrap">
                    <input
                        id="password"
                        class="login-input has-toggle"
                        name="password"
                        type="password"
                        placeholder="••••••••"
                        autocomplete="current-password"
                        required
                    >
                    <button type="button" class="toggle-pwd" onclick="togglePassword()" aria-label="Tampilkan kata sandi">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </button>
                </div>
            </div>

            <button class="login-btn" type="submit">Masuk</button>
        </form>

        <div class="login-footer">
            <a href="{{ route('landing') }}">&larr; Kembali ke beranda toko</a>
        </div>
    </div>

    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            input.type = input.type === 'password' ? 'text' : 'password';
        }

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
</body>
</html>
