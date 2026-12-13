@extends('layouts.shop')

@section('title', 'Pesanan ' . $order->code)

@php
    $isWaiting = $order->status === \App\Models\Order::PENDING || ($order->status === \App\Models\Order::PAID && !$order->voucher_code);
@endphp

@if ($isWaiting)
    @section('head')
        <meta http-equiv="refresh" content="20">
    @endsection
@endif

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/order-show.css') }}">
@endpush

@section('content')
<div class="os-wrap"
     id="order-root"
     data-waiting="{{ $isWaiting ? '1' : '0' }}"
     data-status-url="{{ route('order.status.json', $order->code) }}"
     data-initial-status="{{ $order->status }}">

    <div class="os-header">
        <h1 class="os-title">Pesanan {{ $order->code }}</h1>
        <span class="badge {{ $order->status }}">{{ $order->statusLabel() }}</span>
    </div>

    <div class="os-summary">
        <div>
            <div class="os-summary-name">{{ $order->package_name }}</div>
            <div class="muted os-summary-dur">
                Durasi aktif {{ $order->durationLabel() }}
                @if ($order->node_name)
                    &middot; Lokasi: <strong>{{ $order->node_name }}</strong>
                @endif
            </div>
        </div>
        <div class="os-summary-price">{{ $order->priceLabel() }}</div>
    </div>

    @if ($isWaiting)
        <div class="os-refresh-bar">
            <span><span class="os-pulse-dot" aria-hidden="true"></span>Cek status otomatis dalam <strong id="refresh-sec">20</strong> dtk</span>
            <button type="button" class="btn small ghost" onclick="location.reload()">Segarkan</button>
        </div>
    @endif

    @if ($order->status === \App\Models\Order::PAID && $order->voucher_code)
        <div class="card">
            <div class="os-center">
                <span class="os-badge-ok">Voucher Aktif &amp; Siap Dipakai</span>
            </div>

            <div class="os-voucher-hero">
                <div class="os-voucher-kicker">Kode Voucher Wi-Fi</div>
                <div class="code" id="voucher">{{ $order->voucher_code }}</div>
                @if ($order->node_name)
                    <div class="muted" style="font-size: 0.85rem; margin-top: 6px;">
                        Khusus lokasi: <strong>{{ $order->node_name }} ({{ $order->node_code }})</strong>
                    </div>
                @endif
            </div>

            <div class="row os-action-row">
                <button class="btn small block" type="button" data-copy="{{ $order->voucher_code }}" data-copy-msg="Kode voucher tersalin ✓">Salin Kode Voucher</button>
                <button class="btn small ghost block" type="button" data-copy="__URL__" data-copy-msg="Tautan pesanan tersalin ✓">Salin Tautan</button>
            </div>

            <ol class="muted os-steps">
                <li>
                    Sambungkan perangkat ke Wi-Fi
                    @if ($order->node_name)
                        di lokasi <strong>{{ $order->node_name }}</strong>
                    @elseif (config('shop.wifi_name'))
                        <strong>{{ config('shop.wifi_name') }}</strong>
                    @endif.
                </li>
                <li>Buka halaman login captive portal, lalu masukkan kode di atas.</li>
                <li>Masa aktif <strong>{{ $order->durationLabel() }}</strong> mulai berjalan saat login pertama kali.</li>
            </ol>

            <div class="os-check-foot">
                <a class="os-check-link" href="{{ route('check.form') }}">Cek sisa waktu voucher &rarr;</a>
            </div>
        </div>
        <p class="muted os-save-note">Simpan tautan halaman ini untuk melihat kembali kode voucher kapan saja.</p>

    @elseif ($order->status === \App\Models\Order::PAID)
        <div class="card os-issuing-card">
            <strong class="os-issuing-title">Pembayaran Sudah Diterima</strong>
            <p class="muted os-issuing-desc">
                Sistem sedang menerbitkan kode voucher secara otomatis. Halaman ini akan memuat ulang sendiri dalam beberapa detik.
            </p>
        </div>

    @elseif ($order->status === \App\Models\Order::PENDING)
        <div class="card">
            <h2 class="os-section-title">Instruksi Pembayaran</h2>

            <div class="os-gateway-box">
                <div class="os-gateway-badge">AXEN Pay &middot; Verifikasi OCR Otomatis</div>
                <div class="os-gateway-title">Transfer &amp; Unggah Bukti Pembayaran</div>
                <p class="muted os-gateway-desc">
                    Bayar tepat sebesar <strong>{{ $order->priceLabel() }}</strong>
                    <button type="button" class="btn small ghost os-copy-inline" data-copy="{{ $order->price }}" data-copy-msg="Nominal {{ $order->price }} tersalin ✓">Salin nominal</button>
                    ke akun kasir resmi di bawah, lalu unggah struk/screenshot untuk verifikasi instan.
                </p>

                @if (config('shop.payment.qris_image'))
                    <div class="os-qris-wrap">
                        <div class="os-qris-box" id="qris-trigger" title="Ketuk untuk memperbesar QRIS">
                            <img class="os-qris-img" src="{{ asset(config('shop.payment.qris_image')) }}" alt="QRIS pembayaran">
                        </div>
                        <div class="muted os-qris-hint">Ketuk gambar QRIS untuk memperbesar</div>
                    </div>
                @endif

                @if (config('shop.payment.bank_account'))
                    <div class="card os-bank-card">
                        <div class="row os-bank-row">
                            <div>
                                <div class="muted os-bank-name">{{ config('shop.payment.bank_name') }}</div>
                                <div class="os-bank-acc">{{ config('shop.payment.bank_account') }}</div>
                                <div class="muted os-bank-holder">Penerima: <strong>{{ config('shop.payment.bank_holder') }}</strong></div>
                            </div>
                            <button type="button" class="btn small ghost" data-copy="{{ config('shop.payment.bank_account') }}" data-copy-msg="Nomor rekening tersalin ✓">Salin No. Rek</button>
                        </div>
                    </div>
                @endif

                @if (!config('shop.payment.bank_account') && !config('shop.payment.qris_image'))
                    <p class="muted os-gateway-desc">Metode pembayaran belum diatur. Silakan hubungi admin.</p>
                @endif

                <form method="POST" action="{{ route('order.proof', $order->code) }}" enctype="multipart/form-data" id="proof-upload-form" class="os-upload-zone">
                    @csrf
                    <label for="proof-input" class="os-upload-label">
                        Unggah Foto / Screenshot Bukti Bayar
                    </label>
                    <input
                        type="file"
                        name="proof"
                        id="proof-input"
                        accept="image/jpeg,image/png,image/webp"
                        required
                        class="os-upload-input"
                    >
                    @error('proof')
                        <div class="os-field-err">{{ $message }}</div>
                    @enderror

                    <div id="proof-preview-wrap" class="os-preview-wrap">
                        <img id="proof-preview-img" class="os-preview-img" src="" alt="Pratinjau bukti">
                    </div>

                    <button type="submit" class="btn block" id="proof-submit-btn">
                        Kirim &amp; Verifikasi Bukti Bayar ({{ $order->priceLabel() }})
                    </button>
                </form>
            </div>

            @if (config('shop.contact_wa'))
                @php
                    $waNumber = preg_replace('/\D/', '', config('shop.contact_wa'));
                @endphp
                <a class="btn ghost block os-wa-btn" target="_blank" rel="noopener" href="https://wa.me/{{ $waNumber }}?text={{ rawurlencode('Halo, saya butuh bantuan untuk pesanan ' . $order->code . ' (' . $order->priceLabel() . ').') }}">Butuh bantuan? Hubungi Admin &nearr;</a>
            @endif
        </div>

    @else
        <div class="card">
            <strong class="os-rejected-title">Pesanan ini ditolak.</strong>
            <p class="muted os-rejected-desc">Jika kamu merasa ini keliru, hubungi admin dengan menyebutkan kode pesanan <strong>{{ $order->code }}</strong>.</p>
        </div>
    @endif
</div>

@if (config('shop.payment.qris_image'))
<div class="os-qris-modal" id="qris-modal" role="dialog" aria-label="Perbesar QRIS">
    <img src="{{ asset(config('shop.payment.qris_image')) }}" alt="QRIS pembayaran penuh">
</div>
@endif
@endsection

@push('scripts')
    <script src="{{ asset('js/order-show.js') }}"></script>
@endpush
