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
<style>
    .refresh-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 14px;
        border-radius: 10px;
        background: rgba(59, 130, 246, 0.10);
        border: 1px solid rgba(96, 165, 250, 0.25);
        font-size: 0.84rem;
        color: #BFDBFE;
        margin-bottom: 16px;
    }

    .qris-box {
        background: #F3F4F6;
        padding: 12px;
        border-radius: 12px;
        display: inline-block;
        cursor: zoom-in;
        transition: transform 0.15s ease;
    }

    .qris-box:hover { transform: scale(1.02); }

    .qris-modal {
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.82);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 20px;
        z-index: 90;
        cursor: zoom-out;
    }

    .qris-modal.open { display: flex; }

    .qris-modal img {
        max-width: 100%;
        max-height: 85vh;
        background: #FFFFFF;
        padding: 16px;
        border-radius: 16px;
    }
</style>
@endpush

@section('content')
<div style="max-width:540px;margin:0 auto">
    <div class="row" style="justify-content:space-between;margin-bottom:6px">
        <h1 style="margin:0">Pesanan {{ $order->code }}</h1>
        <span class="badge {{ $order->status }}">{{ $order->statusLabel() }}</span>
    </div>
    <p class="muted" style="margin-bottom:18px">
        {{ $order->package_name }} ({{ $order->durationLabel() }}) &middot; <strong style="color:#F3F4F6">{{ $order->priceLabel() }}</strong>
    </p>

    @if ($isWaiting)
        <div class="refresh-bar">
            <span>Memeriksa status otomatis dalam <strong id="refresh-sec">20</strong> detik...</span>
            <button type="button" class="btn small ghost" onclick="location.reload()">Cek sekarang</button>
        </div>
    @endif

    @if ($order->status === \App\Models\Order::PAID && $order->voucher_code)
        <div class="card">
            <h2>Kode voucher kamu</h2>
            <div class="code" id="voucher">{{ $order->voucher_code }}</div>
            <div class="row" style="margin:12px 0 18px">
                <button class="btn small block" type="button" onclick="window.copyText('{{ $order->voucher_code }}', 'Kode voucher tersalin ✓')">Salin kode voucher</button>
                <button class="btn small ghost block" type="button" onclick="window.copyText(window.location.href, 'Tautan pesanan tersalin ✓')">Salin tautan halaman ini</button>
            </div>
            <ol class="muted" style="padding-left:20px;margin:0;font-size:.9rem;line-height:1.65">
                <li>Sambungkan perangkat ke Wi-Fi @if (config('shop.wifi_name')) <strong style="color:#F3F4F6">{{ config('shop.wifi_name') }}</strong>@endif.</li>
                <li>Buka halaman login yang muncul, lalu masukkan kode di atas.</li>
                <li>Waktu <strong style="color:#F3F4F6">{{ $order->durationLabel() }}</strong> mulai dihitung saat kode pertama dipakai.</li>
            </ol>
            <div style="margin-top:16px;padding-top:14px;border-top:1px solid var(--border)">
                <a href="{{ route('check.form') }}" style="font-weight:600;text-decoration:none;font-size:.92rem">Cek sisa waktu voucher &rarr;</a>
            </div>
        </div>
        <p class="muted" style="margin-top:12px;font-size:.84rem">Simpan alamat halaman ini. Siapa pun yang memiliki tautan ini dapat melihat kode voucher.</p>

    @elseif ($order->status === \App\Models\Order::PAID)
        <div class="card">
            <strong>Pembayaran sudah diterima.</strong>
            <p class="muted" style="margin:6px 0 0;font-size:.9rem">Voucher sedang diproses oleh sistem. Halaman ini memperbarui diri otomatis; bila belum muncul, silakan hubungi admin.</p>
        </div>

    @elseif ($order->status === \App\Models\Order::PENDING)
        <div class="card">
            <h2>Instruksi pembayaran</h2>
            <p style="font-size:.94rem">
                Transfer tepat sebesar <strong>{{ $order->priceLabel() }}</strong>
                <button type="button" class="btn small ghost" style="margin-left:6px" onclick="window.copyText('{{ $order->price }}', 'Nominal {{ $order->price }} tersalin ✓')">Salin nominal</button>
                dan cantumkan kode <strong>{{ $order->code }}</strong> pada berita transfer.
            </p>

            @if (config('shop.payment.bank_account'))
                <div class="card" style="background:var(--glass-soft);margin:14px 0;padding:16px">
                    <div class="row" style="justify-content:space-between;align-items:flex-start">
                        <div>
                            <div class="muted" style="font-size:.82rem">{{ config('shop.payment.bank_name') }}</div>
                            <div style="font:700 1.35rem ui-monospace,SFMono-Regular,Menlo,monospace;margin:3px 0;letter-spacing:.04em;color:#F9FAFB">{{ config('shop.payment.bank_account') }}</div>
                            <div class="muted" style="font-size:.85rem">a.n. {{ config('shop.payment.bank_holder') }}</div>
                        </div>
                        <button type="button" class="btn small ghost" onclick="window.copyText('{{ config('shop.payment.bank_account') }}', 'Nomor rekening tersalin ✓')">Salin No. Rek</button>
                    </div>
                </div>
            @endif

            @if (config('shop.payment.qris_image'))
                <p class="muted" style="margin:12px 0 8px;font-size:.88rem">Atau scan QRIS (ketuk gambar untuk memperbesar):</p>
                <div class="qris-box" id="qris-trigger">
                    <img src="{{ asset(config('shop.payment.qris_image')) }}" alt="QRIS pembayaran" style="display:block;max-width:100%;width:230px;border-radius:6px">
                </div>
            @endif

            @if (!config('shop.payment.bank_account') && !config('shop.payment.qris_image'))
                <p class="muted">Metode pembayaran belum diatur. Silakan hubungi admin.</p>
            @endif

            @if (config('shop.contact_wa'))
                <a class="btn ghost block" style="margin-top:18px" target="_blank" href="https://wa.me/{{ config('shop.contact_wa') }}?text={{ rawurlencode('Halo, saya sudah membayar pesanan ' . $order->code . ' (' . $order->priceLabel() . ').') }}">Kirim bukti bayar via WhatsApp &nearr;</a>
            @endif
        </div>

    @else
        <div class="card">
            <strong style="color:var(--bad)">Pesanan ini ditolak.</strong>
            <p class="muted" style="margin:6px 0 0;font-size:.9rem">Jika kamu merasa ini keliru, hubungi admin dengan menyebutkan kode pesanan <strong>{{ $order->code }}</strong>.</p>
        </div>
    @endif
</div>

@if (config('shop.payment.qris_image'))
<div class="qris-modal" id="qris-modal" role="dialog" aria-label="Perbesar QRIS">
    <img src="{{ asset(config('shop.payment.qris_image')) }}" alt="QRIS pembayaran penuh">
</div>
@endif
@endsection

@push('scripts')
<script>
    // Hitung mundur 20 detik
    (function () {
        var el = document.getElementById('refresh-sec');
        if (!el) return;
        var s = 20;
        setInterval(function () {
            if (s > 1) {
                s--;
                el.textContent = s;
            }
        }, 1000);
    })();

    // Modal zoom QRIS
    (function () {
        var trigger = document.getElementById('qris-trigger');
        var modal = document.getElementById('qris-modal');
        if (!trigger || !modal) return;
        trigger.addEventListener('click', function () { modal.classList.add('open'); });
        modal.addEventListener('click', function () { modal.classList.remove('open'); });
    })();
</script>
@endpush
