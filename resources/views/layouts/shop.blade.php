<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#a8501f">
    <title>@yield('title', config('shop.name'))</title>
    @yield('head')
    <link rel="stylesheet" href="{{ asset('css/shop.css') }}">
    @stack('styles')
    {{-- Tema oranye-hitam: wajib paling akhir agar menimpa css lama --}}
    <link rel="preload" href="{{ asset('fonts/Montserrat-latin-variable.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/axen-theme.css') }}">
    <script>if (!matchMedia('(prefers-reduced-motion: reduce)').matches) document.documentElement.classList.add('rv');</script>
</head>
<body class="shop">
<header class="top">
    <div class="wrap">
        <a class="brand" href="{{ route('landing') }}">
            <svg class="brand-mark" viewBox="0 0 48 48" fill="none" aria-hidden="true">
                <path d="M5 17.5C15.8 7.9 32.2 7.9 43 17.5M11.5 24C18.6 17.7 29.4 17.7 36.5 24M18 30.5C21.5 27.4 26.5 27.4 30 30.5" stroke="currentColor" stroke-width="4.2" stroke-linecap="round"/>
                <circle cx="24" cy="37" r="3.5" fill="currentColor"/>
            </svg>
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

<script src="{{ asset('js/shop.js') }}"></script>
<script src="{{ asset('js/axen-theme.js') }}" defer></script>
@stack('scripts')
</body>
</html>
