<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0f0c0a">
    <title>Masuk Admin &amp; Kasir — {{ config('shop.name', 'AXEN') }}</title>
    <link rel="stylesheet" href="{{ asset('css/admin-login.css') }}">
    <link rel="preload" href="{{ asset('fonts/Montserrat-latin-variable.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/axen-theme.css') }}">
</head>
<body class="page-login">
    <canvas id="galaxy-canvas" aria-hidden="true"></canvas>

    <div class="login-card">
        <div class="login-header">
            <div class="login-icon" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
            </div>
            <h1>Masuk Panel</h1>
            <p>Kelola pesanan dan voucher {{ config('shop.name', 'AXEN') }}</p>
        </div>

        @if (session('status'))
            <div class="login-alert" role="status" style="border-color: #22c55e; color: #86efac;">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="login-alert" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <form id="admin-login-form" method="POST" action="{{ route('login.attempt') }}">
            @csrf

            <div class="login-group">
                <label for="email">Email</label>
                <input
                    id="email"
                    class="login-input"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    placeholder="email@domain.com"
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
                    <button type="button" id="toggle-pwd" class="toggle-pwd" aria-label="Tampilkan kata sandi">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </button>
                </div>
            </div>

            <button class="login-btn" id="login-submit-btn" type="submit">Masuk</button>
        </form>

        <div class="login-footer" style="display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap;">
            <a href="{{ route('landing') }}">&larr; Kembali ke toko</a>
            <a href="{{ route('cashier.register') }}">Daftar sebagai kasir &rarr;</a>
        </div>
    </div>

    <script src="{{ asset('js/admin-login.js') }}"></script>
</body>
</html>
