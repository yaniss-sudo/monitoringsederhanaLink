@extends('layouts.shop')

@section('title', config('shop.name') . ' — Voucher Wi-Fi')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}">
@endpush

@section('content')
<section class="hero3d" id="hero3d" aria-label="{{ config('shop.name') }}">
    <canvas class="hero3d-canvas" id="hero3d-canvas" aria-hidden="true"></canvas>
    <div class="hero3d-inner">
        <div class="hero3d-copy">
            <span class="lp-pill">Voucher Wi-Fi Instan</span>
            <h1>{{ config('shop.name') }}</h1>
            <p>{{ config('shop.tagline') }}</p>
            <div class="row">
                <a class="btn" href="#paket">Pilih paket</a>
                <a class="btn ghost" href="{{ route('check.form') }}">Cek sisa waktu</a>
            </div>
        </div>
    </div>
</section>

<section class="lp-section">
    <h2>Cara mendapatkan akses</h2>
    <ol class="lp-steps">
        <li class="card interactive">
            <span class="lp-step-num">1</span>
            <div><strong>Pilih paket &amp; lokasi</strong></div>
            <p class="muted" style="margin:4px 0 0;font-size:.88rem">Tentukan durasi akses internet dan lokasi WiFi (Node) tempatmu berada.</p>
        </li>
        <li class="card interactive">
            <span class="lp-step-num">2</span>
            <div><strong>Bayar</strong></div>
            <p class="muted" style="margin:4px 0 0;font-size:.88rem">Transfer, scan QRIS, atau bayar tunai ke kasir lokasi.</p>
        </li>
        <li class="card interactive">
            <span class="lp-step-num">3</span>
            <div><strong>Terima voucher</strong></div>
            <p class="muted" style="margin:4px 0 0;font-size:.88rem">Kode muncul di halaman pesananmu dan berlaku di lokasi WiFi tersebut.</p>
        </li>
    </ol>
</section>

<section id="paket" class="lp-section">
    <div class="lp-section-head">
        <h2>Paket tersedia</h2>
        @if ($packages->count() > 3)
            <input type="search" id="pkg-filter" class="lp-search" placeholder="Cari paket / durasi..." aria-label="Cari paket">
        @endif
    </div>

    @forelse ($packages as $p)
        @if ($loop->first)<div class="grid" id="pkg-grid">@endif
        <div class="card interactive lp-pkg-card" data-search="{{ strtolower($p->name . ' ' . $p->durationLabel() . ' ' . $p->description) }}">
            <div class="lp-pkg-head">
                <strong style="font-size:1.05rem">{{ $p->name }}</strong>
                <span class="lp-pkg-dur">{{ $p->durationLabel() }}</span>
            </div>
            <div class="price">{{ $p->priceLabel() }}</div>
            @if ($p->description)
                <p class="lp-pkg-desc">{{ $p->description }}</p>
            @endif
            <div class="lp-pkg-foot">
                <a class="btn block" href="{{ route('order.create', array_filter(['package' => $p, 'node' => request('node')])) }}">Pesan sekarang</a>
            </div>
        </div>
        @if ($loop->last)</div>@endif
    @empty
        <div class="card muted" style="text-align:center;padding:28px">Belum ada paket yang tersedia. Silakan hubungi admin.</div>
    @endforelse
    <div id="pkg-empty" class="card muted" style="display:none;text-align:center;padding:24px">Tidak ada paket yang cocok dengan pencarianmu.</div>
</section>

<section class="lp-section">
    <h2>Pertanyaan umum</h2>
    <div class="lp-faq-list" id="faq-list">
        <details class="lp-faq">
            <summary>Kapan waktu voucher mulai dihitung?</summary>
            <p>Sejak kode pertama kali dipakai untuk login di Wi-Fi, bukan sejak pembelian.</p>
        </details>
        <details class="lp-faq">
            <summary>Apakah voucher bisa dipakai di lokasi WiFi lain?</summary>
            <p>Tidak. Voucher hanya berlaku di lokasi WiFi (Node) yang kamu pilih saat pembelian.</p>
        </details>
        <details class="lp-faq">
            <summary>Bisa dipakai di beberapa perangkat?</summary>
            <p>Satu voucher terkunci ke satu perangkat yang pertama kali memakainya.</p>
        </details>
        <details class="lp-faq">
            <summary>Bagaimana jika voucher belum muncul setelah bayar?</summary>
            <p>Admin atau kasir lokasi perlu mengecek pembayaranmu lebih dulu. Halaman pesanan memperbarui diri otomatis @if (config('shop.contact_wa')) dan kamu bisa menghubungi admin lewat WhatsApp @endif.</p>
        </details>
        <details class="lp-faq">
            <summary>Bagaimana cara melihat sisa waktu?</summary>
            <p>Buka menu <a href="{{ route('check.form') }}">Cek sisa waktu</a> dan masukkan kode voucher.</p>
        </details>
    </div>
</section>

@if (config('shop.contact_wa'))
@php
    $waNumber = preg_replace('/\D/', '', config('shop.contact_wa'));
    $waPesan  = "Halo admin, saya butuh bantuan untuk voucher WiFi.\nKendala: ";
@endphp
<section class="lp-section card interactive lp-help">
    <div>
        <strong>Butuh bantuan?</strong>
        <p class="muted" style="margin:4px 0 0;font-size:.88rem">Hubungi admin langsung lewat WhatsApp jika ada kendala pembayaran atau koneksi.</p>
    </div>
    <a class="btn ghost"
       href="https://wa.me/{{ $waNumber }}?text={{ rawurlencode($waPesan) }}"
       target="_blank" rel="noopener">Chat WhatsApp &nearr;</a>
</section>
@endif
@endsection

@push('scripts')
    <script src="{{ asset('js/landing.js') }}"></script>
    <script type="importmap">{"imports":{"three":"{{ asset('js/vendor/three/three.module.min.js') }}","three/addons/":"{{ asset('js/vendor/three/addons/') }}/"}}</script>
    <script type="module" src="{{ asset('js/hero3d.js') }}"></script>
@endpush
