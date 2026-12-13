<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0f0c0a">
    <title>@yield('title', 'Panel') — {{ config('shop.name', 'AXEN') }}</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    @stack('styles')
    <link rel="preload" href="{{ asset('fonts/Montserrat-latin-variable.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/axen-theme.css') }}">
</head>
<body class="admin">
    <header class="admin-nav">
        <div class="admin-nav-inner">
            <div class="admin-nav-left">
                <a href="{{ route('admin.orders') }}" class="admin-brand">
                    <svg class="admin-brand-mark" viewBox="0 0 48 48" fill="none" aria-hidden="true">
                        <path d="M5 17.5C15.8 7.9 32.2 7.9 43 17.5M11.5 24C18.6 17.7 29.4 17.7 36.5 24M18 30.5C21.5 27.4 26.5 27.4 30 30.5" stroke="currentColor" stroke-width="4.2" stroke-linecap="round"/>
                        <circle cx="24" cy="37" r="3.5" fill="currentColor"/>
                    </svg>
                    <span>{{ config('shop.name', 'AXEN') }}</span>
                    <span class="admin-badge">
                        {{ auth()->user()->isAdmin() ? 'Pengelola' : 'Mitra Kasir' }}
                    </span>
                </a>

                <nav class="admin-links">
                    <a href="{{ route('admin.orders') }}"
                       class="admin-link {{ request()->routeIs('admin.orders*') ? 'active' : '' }}">
                        Pesanan
                    </a>

                    <a href="{{ route('admin.stocks') }}"
                       class="admin-link {{ request()->routeIs('admin.stocks*') ? 'active' : '' }}">
                        {{ auth()->user()->isAdmin() ? 'Request Stok' : 'Stok & Request' }}
                    </a>

                    <a href="{{ route('admin.finance') }}"
                       class="admin-link {{ request()->routeIs('admin.finance*') ? 'active' : '' }}">
                        Keuangan
                    </a>

                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.cashiers') }}"
                           class="admin-link {{ request()->routeIs('admin.cashiers*') ? 'active' : '' }}">
                            Mitra Kasir
                        </a>
                        <a href="{{ route('admin.packages') }}"
                           class="admin-link {{ request()->routeIs('admin.packages*') ? 'active' : '' }}">
                            Paket
                        </a>
                    @endif
                </nav>
            </div>

            <div class="admin-actions">
                <a href="{{ route('landing') }}" target="_blank" rel="noopener" class="btn-store">Lihat Toko &nearr;</a>
                <form method="POST" action="{{ route('logout') }}" class="logout-form">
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

    <div id="adm-toast" class="adm-toast" role="status" aria-live="polite"></div>

    <script src="{{ asset('js/admin.js') }}"></script>
    @stack('scripts')
</body>
</html>
