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
    .order-wrap {
        max-width: 500px;
        margin: 0 auto;
    }

    .order-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 6px;
    }

    .order-summary {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 12px 16px;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.03);
        border: 1px solid rgba(255, 255, 255, 0.08);
        margin-bottom: 16px;
        font-size: 0.92rem;
    }

    .refresh-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 14px;
        border-radius: 12px;
        background: rgba(59, 130, 246, 0.10);
        border: 1px solid rgba(96, 165, 250, 0.25);
        font-size: 0.83rem;
        color: #BFDBFE;
        margin-bottom: 16px;
    }

    .pulse-dot {
        display: inline-block;
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #38BDF8;
        margin-right: 8px;
        box-shadow: 0 0 0 0 rgba(56, 189, 248, 0.7);
        animation: pulseRing 1.8s infinite;
    }

    @keyframes pulseRing {
        0%   { box-shadow: 0 0 0 0 rgba(56, 189, 248, 0.65); }
        70%  { box-shadow: 0 0 0 7px rgba(56, 189, 248, 0); }
        100% { box-shadow: 0 0 0 0 rgba(56, 189, 248, 0); }
    }

    .alert-box {
        padding: 12px 14px;
        border-radius: 12px;
        font-size: 0.88rem;
        margin-bottom: 16px;
        line-height: 1.5;
    }

    .alert-error {
        background: rgba(239, 68, 68, 0.12);
        border: 1px solid rgba(248, 113, 113, 0.35);
        color: #FECACA;
    }

    .alert-success {
        background: rgba(16, 185, 129, 0.12);
        border: 1px solid rgba(52, 211, 153, 0.35);
        color: #A7F3D0;
    }

    .gateway-box {
        padding: 18px;
        border-radius: 14px;
        background: linear-gradient(145deg, rgba(14, 165, 233, 0.14), rgba(59, 130, 246, 0.08));
        border: 1px solid rgba(56, 189, 248, 0.35);
        box-shadow: 0 10px 28px -12px rgba(14, 165, 233, 0.35);
        margin-bottom: 16px;
    }

    .gateway-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.74rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #7DD3FC;
        background: rgba(14, 165, 233, 0.18);
        border: 1px solid rgba(56, 189, 248, 0.3);
        padding: 3px 9px;
        border-radius: 999px;
        margin-bottom: 8px;
    }

    .qris-wrap {
        text-align: center;
        margin: 14px 0;
    }

    .qris-box {
        background: #FFFFFF;
        padding: 12px;
        border-radius: 14px;
        display: inline-block;
        cursor: zoom-in;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.35);
        transition: transform 0.18s ease, box-shadow 0.18s ease;
    }

    .qris-box:hover {
        transform: translateY(-2px) scale(1.02);
        box-shadow: 0 12px 30px rgba(0, 0, 0, 0.45);
    }

    .upload-zone {
        margin-top: 14px;
        padding: 14px;
        border-radius: 12px;
        background: rgba(15, 23, 42, 0.45);
        border: 1px dashed rgba(56, 189, 248, 0.42);
    }

    .upload-input {
        display: block;
        width: 100%;
        padding: 8px;
        border-radius: 8px;
        background: rgba(255, 255, 255, 0.04);
        border: 1px solid rgba(255, 255, 255, 0.12);
        color: #E2E8F0;
        font-size: 0.84rem;
        margin-bottom: 10px;
    }

    .qris-modal {
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.84);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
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
        border-radius: 18px;
    }

    .voucher-hero {
        text-align: center;
        padding: 18px 16px;
        border-radius: 14px;
        background: linear-gradient(145deg, rgba(16, 185, 129, 0.14), rgba(5, 150, 105, 0.06));
        border: 1px solid rgba(52, 211, 153, 0.35);
        margin: 10px 0 16px;
    }

    .voucher-hero .code {
        margin: 6px 0 0;
        font-size: 2rem;
        letter-spacing: 0.14em;
    }
</style>
@endpush

@section('content')
<div class="order-wrap">
    <div class="order-header">
        <h1 style="margin:0;font-size:1.55rem">Pesanan {{ $order->code }}</h1>
        <span class="badge {{ $order->status }}">{{ $order->statusLabel() }}</span>
    </div>

    <div class="order-summary">
        <div>
            <div style="font-weight:600;color:#F3F4F6">{{ $order->package_name }}</div>
            <div class="muted" style="font-size:.82rem">Durasi aktif {{ $order->durationLabel() }}</div>
        </div>
        <div style="font-size:1.15rem;font-weight:700;color:#F9FAFB">{{ $order->priceLabel() }}</div>
    </div>

    @if (session('error'))
        <div class="alert-box alert-error">{{ session('error') }}</div>
    @endif

    @if (session('success'))
        <div class="alert-box alert-success">{{ session('success') }}</div>
    @endif

    @if ($isWaiting)
        <div class="refresh-bar">
            <span><span class="pulse-dot"></span>Cek status otomatis dalam <strong id="refresh-sec">20</strong> dtk</span>
            <button type="button" class="btn small ghost" onclick="location.reload()">Segarkan</button>
        </div>
    @endif

    @if ($order->status === \App\Models\Order::PAID && $order->voucher_code)
        <div class="card">
            <div style="text-align:center">
                <span class="gateway-badge" style="color:#6EE7B7;background:rgba(16,185,129,.16);border-color:rgba(52,211,153,.35)">
                    Voucher Aktif & Siap Dipakai
                </span>
            </div>

            <div class="voucher-hero">
                <div class="muted" style="font-size:.8rem;text-transform:uppercase;letter-spacing:.08em">Kode Voucher Wi-Fi</div>
                <div class="code" id="voucher">{{ $order->voucher_code }}</div>
            </div>

            <div class="row" style="margin:0 0 18px;gap:10px">
                <button class="btn small block" type="button" onclick="window.copyText('{{ $order->voucher_code }}', 'Kode voucher tersalin ✓')">Salin Kode Voucher</button>
                <button class="btn small ghost block" type="button" onclick="window.copyText(window.location.href, 'Tautan pesanan tersalin ✓')">Salin Tautan</button>
            </div>

            <ol class="muted" style="padding-left:18px;margin:0;font-size:.88rem;line-height:1.7">
                <li>Sambungkan perangkat ke Wi-Fi @if (config('shop.wifi_name'))<strong style="color:#F3F4F6">{{ config('shop.wifi_name') }}</strong>@endif.</li>
                <li>Buka halaman login captive portal, lalu masukkan kode di atas.</li>
                <li>Masa aktif <strong style="color:#F3F4F6">{{ $order->durationLabel() }}</strong> mulai berjalan saat login pertama kali.</li>
            </ol>

            <div style="margin-top:16px;padding-top:14px;border-top:1px solid var(--border);text-align:center">
                <a href="{{ route('check.form') }}" style="font-weight:600;text-decoration:none;font-size:.9rem">Cek sisa waktu voucher &rarr;</a>
            </div>
        </div>
        <p class="muted" style="margin-top:12px;font-size:.82rem;text-align:center">Simpan tautan halaman ini untuk melihat kembali kode voucher kapan saja.</p>

    @elseif ($order->status === \App\Models\Order::PAID)
        <div class="card" style="text-align:center;padding:24px 18px">
            <strong style="font-size:1.05rem;color:#F9FAFB">Pembayaran Sudah Diterima</strong>
            <p class="muted" style="margin:8px 0 0;font-size:.9rem;line-height:1.55">
                Sistem sedang menerbitkan kode voucher secara otomatis. Halaman ini akan memuat ulang sendiri dalam beberapa detik.
            </p>
        </div>

    @elseif ($order->status === \App\Models\Order::PENDING)
        <div class="card">
            <h2 style="margin-bottom:14px">Instruksi Pembayaran</h2>

            <div class="gateway-box">
                <div class="gateway-badge">AXEN Pay &middot; Verifikasi OCR Otomatis</div>
                <div style="font-weight:700;color:#F0F9FF;margin-bottom:4px;font-size:.96rem">
                    Transfer & Unggah Bukti Pembayaran
                </div>
                <p class="muted" style="font-size:.84rem;margin:0 0 12px;line-height:1.5">
                    Bayar tepat sebesar <strong style="color:#F9FAFB">{{ $order->priceLabel() }}</strong>
                    <button type="button" class="btn small ghost" style="margin-left:4px;padding:2px 8px;font-size:.75rem" onclick="window.copyText('{{ $order->price }}', 'Nominal {{ $order->price }} tersalin ✓')">Salin nominal</button>
                    ke akun kasir resmi di bawah, lalu unggah struk/screenshot untuk verifikasi instan.
                </p>

                @if (config('shop.payment.qris_image'))
                    <div class="qris-wrap">
                        <div class="qris-box" id="qris-trigger" title="Ketuk untuk memperbesar QRIS">
                            <img src="{{ asset(config('shop.payment.qris_image')) }}" alt="QRIS pembayaran" style="display:block;max-width:100%;width:205px;border-radius:8px">
                        </div>
                        <div class="muted" style="font-size:.76rem;margin-top:6px">Ketuk gambar QRIS untuk memperbesar</div>
                    </div>
                @endif

                @if (config('shop.payment.bank_account'))
                    <div class="card" style="background:rgba(15,23,42,.55);margin:12px 0;padding:12px 14px">
                        <div class="row" style="justify-content:space-between;align-items:center">
                            <div>
                                <div class="muted" style="font-size:.78rem">{{ config('shop.payment.bank_name') }}</div>
                                <div style="font:700 1.15rem ui-monospace,SFMono-Regular,Menlo,monospace;margin:2px 0;letter-spacing:.04em;color:#F9FAFB">{{ config('shop.payment.bank_account') }}</div>
                                <div class="muted" style="font-size:.8rem">Penerima: <strong style="color:#E2E8F0">{{ config('shop.payment.bank_holder') }}</strong></div>
                            </div>
                            <button type="button" class="btn small ghost" onclick="window.copyText('{{ config('shop.payment.bank_account') }}', 'Nomor rekening tersalin ✓')">Salin No. Rek</button>
                        </div>
                    </div>
                @endif

                @if (!config('shop.payment.bank_account') && !config('shop.payment.qris_image'))
                    <p class="muted" style="font-size:.85rem">Metode pembayaran belum diatur. Silakan hubungi admin.</p>
                @endif

                {{-- Form Unggah Bukti Bayar -> dikirim ke Port 8090 untuk dibaca OCR & validasi akun kasir --}}
                <form method="POST" action="{{ route('order.proof', $order->code) }}" enctype="multipart/form-data" id="proof-upload-form" class="upload-zone">
                    @csrf
                    <label for="proof-input" style="display:block;font-size:.83rem;font-weight:600;color:#E0F2FE;margin-bottom:6px">
                        Unggah Foto / Screenshot Bukti Bayar
                    </label>
                    <input
                        type="file"
                        name="proof"
                        id="proof-input"
                        accept="image/jpeg,image/png,image/webp"
                        required
                        class="upload-input"
                    >
                    @error('proof')
                        <div style="color:#FCA5A5;font-size:.82rem;margin:-4px 0 10px">{{ $message }}</div>
                    @enderror

                    <div id="proof-preview-wrap" style="display:none;text-align:center;margin-bottom:10px">
                        <img id="proof-preview-img" src="" alt="Pratinjau bukti" style="max-height:185px;border-radius:10px;border:1px solid rgba(255,255,255,.15)">
                    </div>

                    <button type="submit" class="btn block" id="proof-submit-btn">
                        Kirim & Verifikasi Bukti Bayar ({{ $order->priceLabel() }})
                    </button>
                </form>
            </div>

            @if (config('shop.contact_wa'))
                <a class="btn ghost block" style="margin-top:12px;text-align:center;text-decoration:none" target="_blank" href="https://wa.me/{{ config('shop.contact_wa') }}?text={{ rawurlencode('Halo, saya butuh bantuan untuk pesanan ' . $order->code . ' (' . $order->priceLabel() . ').') }}">Butuh bantuan? Hubungi Admin &nearr;</a>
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

    // Fast polling setiap 3 detik saat menunggu pembayaran / penerbitan voucher otomatis
    @if ($isWaiting)
    (function () {
        var statusUrl = "{{ route('order.status.json', $order->code) }}";
        var initialStatus = "{{ $order->status }}";
        setInterval(async function () {
            try {
                var res = await fetch(statusUrl, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                var data = await res.json();
                if (data.status !== initialStatus || data.voucher_code) {
                    window.location.reload();
                }
            } catch (e) {}
        }, 3000);
    })();
    @endif

    // Pratinjau foto bukti & cegah double-submit saat OCR memproses
    (function () {
        var input = document.getElementById('proof-input');
        var wrap = document.getElementById('proof-preview-wrap');
        var img = document.getElementById('proof-preview-img');
        var form = document.getElementById('proof-upload-form');
        var btn = document.getElementById('proof-submit-btn');

        if (input && wrap && img) {
            input.addEventListener('change', function () {
                var file = this.files && this.files[0];
                if (!file) {
                    wrap.style.display = 'none';
                    return;
                }
                img.src = URL.createObjectURL(file);
                wrap.style.display = 'block';
            });
        }

        if (form && btn) {
            form.addEventListener('submit', function () {
                btn.disabled = true;
                btn.textContent = 'Memindai & memverifikasi bukti...';
            });
        }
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
