@extends('layouts.shop')

@section('title', 'Cek sisa waktu voucher')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/check.css') }}">
@endpush

@section('content')
<div class="ck-wrap" id="check-root" data-result-code="{{ $result['code'] ?? '' }}">
    <h1>Cek sisa waktu</h1>
    <p class="muted ck-sub">Masukkan kode voucher untuk melihat status dan sisa durasinya.</p>

    <form class="card" id="check-form" method="POST" action="{{ route('check.run') }}">
        @csrf
        <label for="code">Kode voucher</label>
        <input
            id="code"
            class="ck-input"
            name="code"
            type="text"
            value="{{ $code }}"
            placeholder="CONTOH: WIDS8899"
            maxlength="16"
            autocomplete="off"
            autocapitalize="characters"
            spellcheck="false"
            required
        >
        @error('code')<div class="err">{{ $message }}</div>@enderror

        <div id="ck-history" class="ck-history"></div>

        <button class="btn block ck-submit" id="check-submit-btn" type="submit">Cek Status Voucher</button>
    </form>

    @if ($result)
        @php
            $label = ['unused' => 'Belum dipakai', 'active' => 'Sedang aktif', 'expired' => 'Sudah habis'][$result['status']] ?? $result['status'];
        @endphp
        <div class="card ck-result-card">
            <div class="ck-result-head">
                <span class="ck-code">{{ $result['code'] }}</span>
                <span class="badge {{ $result['status'] }}">{{ $label }}</span>
            </div>

            @if ($result['status'] === 'active')
                <div class="price ck-price">{{ \App\Support\Format::remaining((int) $result['remaining_seconds']) }}</div>
                <div id="live-remaining" class="ck-live-clock" data-seconds="{{ (int) $result['remaining_seconds'] }}"></div>
                <p class="muted ck-meta">
                    tersisa @if (!empty($result['expires_at'])) &middot; berakhir {{ \Illuminate\Support\Carbon::parse($result['expires_at'])->timezone(config('app.timezone'))->translatedFormat('d M Y H:i') }}@endif
                </p>
            @elseif ($result['status'] === 'unused')
                <p class="ck-desc">
                    Voucher berlaku <strong>{{ \App\Support\Format::duration((int) $result['duration_minutes']) }}</strong> dan belum mulai dihitung. Waktu berjalan saat kode pertama dipakai login.
                </p>
            @else
                <p class="ck-desc">
                    Masa aktif voucher ini sudah habis. <a class="ck-buy-link" href="{{ route('landing') }}#paket">Beli paket baru &rarr;</a>
                </p>
            @endif
        </div>
    @endif
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/check.js') }}"></script>
@endpush
