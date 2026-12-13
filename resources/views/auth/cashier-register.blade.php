<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0f0c0a">
    <title>Daftar Kasir — {{ config('shop.name', 'AXEN') }}</title>
    <link rel="stylesheet" href="{{ asset('css/admin-login.css') }}">
    <link rel="preload" href="{{ asset('fonts/Montserrat-latin-variable.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/axen-theme.css') }}">
</head>
<body class="page-login">
    <canvas id="galaxy-canvas" aria-hidden="true"></canvas>

    <div class="login-card" style="max-width: 480px;">
        <div class="login-header">
            <div class="login-icon" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="8.5" cy="7" r="4"></circle>
                    <line x1="20" y1="8" x2="20" y2="14"></line>
                    <line x1="23" y1="11" x2="17" y2="11"></line>
                </svg>
            </div>
            <h1>Daftar Kasir</h1>
            <p>Lengkapi identitas diri untuk verifikasi Admin Utama {{ config('shop.name', 'AXEN') }}.</p>
        </div>

        @if ($errors->any())
            <div class="login-alert" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('cashier.register.store') }}" enctype="multipart/form-data">
            @csrf

            <div class="login-group">
                <label for="name">Nama Lengkap (sesuai KTP)</label>
                <input id="name" class="login-input" name="name" type="text" value="{{ old('name') }}" placeholder="Nama lengkap" required autofocus>
            </div>

            <div class="login-group">
                <label for="nik">NIK (16 Digit KTP)</label>
                <input id="nik" class="login-input" name="nik" type="text" inputmode="numeric" maxlength="16" value="{{ old('nik') }}" placeholder="1108xxxxxxxxxxxx" required>
            </div>

            <div class="login-group">
                <label for="email">Email</label>
                <input id="email" class="login-input" name="email" type="email" value="{{ old('email') }}" placeholder="kasir@domain.com" required>
            </div>

            <div class="login-group">
                <label for="phone">Nomor WhatsApp Aktif</label>
                <input id="phone" class="login-input" name="phone" type="text" value="{{ old('phone') }}" placeholder="081234567890" required>
            </div>

            <div class="login-group">
                <label for="address">Alamat Domisili Lengkap</label>
                <textarea id="address" class="login-input" name="address" rows="2" placeholder="Jalan, Desa/Kelurahan, Kecamatan, Kota" required>{{ old('address') }}</textarea>
            </div>

            <div class="login-group">
                <label for="ktp_photo">Foto KTP (JPG/PNG, maks. 4 MB)</label>
                <input id="ktp_photo" class="login-input" name="ktp_photo" type="file" accept="image/jpeg,image/png,image/webp" required>
            </div>

            <div class="login-group">
                <label for="selfie_photo">Foto Diri / Selfie Terbaru (JPG/PNG, maks. 4 MB)</label>
                <input id="selfie_photo" class="login-input" name="selfie_photo" type="file" accept="image/jpeg,image/png,image/webp" required>
            </div>

            <div class="login-group">
                <label for="password">Kata sandi (min. 8 karakter)</label>
                <input id="password" class="login-input" name="password" type="password" placeholder="••••••••" required>
            </div>

            <div class="login-group">
                <label for="password_confirmation">Konfirmasi Kata sandi</label>
                <input id="password_confirmation" class="login-input" name="password_confirmation" type="password" placeholder="••••••••" required>
            </div>

            <button class="login-btn" type="submit">Kirim Pendaftaran Kasir</button>
        </form>

        <div class="login-footer">
            <a href="{{ route('login') }}">&larr; Sudah punya akun? Masuk di sini</a>
        </div>
    </div>

    <script src="{{ asset('js/admin-login.js') }}"></script>
</body>
</html>
