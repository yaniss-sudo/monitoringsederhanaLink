@extends('layouts.shop')

@section('title', config('shop.name') . ' — Voucher Wi-Fi')

@push('styles')
<style>
    .lp-hero {
        padding: 34px 28px;
        position: relative;
        overflow: hidden;
    }

    .lp-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        background: var(--accent-soft);
        color: var(--accent-text);
        border: 1px solid rgba(59, 130, 246, 0.35);
        padding: 4px 11px;
        border-radius: 999px;
        margin-bottom: 14px;
    }

    .lp-hero h1 { font-size: 1.9rem; }
    .lp-hero p { font-size: 1.02rem; color: var(--muted); max-width: 580px; margin-bottom: 22px; }

    .lp-section { margin-top: 38px; }

    .lp-section-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 14px;
    }

    .lp-section-head h2 { margin: 0; }

    .lp-search {
        max-width: 240px;
        padding: 8px 13px !important;
        font-size: 0.88rem !important;
    }

    .lp-steps {
        list-style: none;
        padding: 0;
        margin: 0;
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 14px;
    }

    .lp-step-num {
        width: 30px;
        height: 30px;
        border-radius: 9px;
        background: var(--accent-soft);
        border: 1px solid rgba(59, 130, 246, 0.35);
        color: var(--accent-text);
        font-size: 0.88rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 10px;
    }

    .lp-pkg-card {
        display: flex;
        flex-direction: column;
    }

    .lp-pkg-card.hidden { display: none; }

    .lp-pkg-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 8px;
    }

    .lp-pkg-dur {
        font-size: 0.76rem;
        font-weight: 600;
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid var(--border);
        color: #E5E7EB;
        padding: 3px 9px;
        border-radius: 999px;
        white-space: nowrap;
    }

    .lp-pkg-desc {
        font-size: 0.88rem;
        color: var(--muted);
        margin: 8px 0 18px;
    }

    .lp-pkg-foot { margin-top: auto; padding-top: 12px; }

    .lp-faq-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .lp-faq {
        background: var(--glass);
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        border: 1px solid var(--border);
        border-radius: 12px;
        overflow: hidden;
    }

    .lp-faq summary {
        list-style: none;
        padding: 15px 18px;
        font-weight: 600;
        font-size: 0.94rem;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .lp-faq summary::-webkit-details-marker { display: none; }
    .lp-faq summary::after { content: "+"; font-size: 1.2rem; color: var(--muted); transition: transform 0.2s ease; }
    .lp-faq[open] summary::after { content: "−"; color: var(--accent-text); }
    .lp-faq[open] summary { border-bottom: 1px solid var(--border); }

    .lp-faq p {
        margin: 0;
        padding: 14px 18px;
        font-size: 0.9rem;
        color: var(--muted);
    }

    .lp-help {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
    }

    @media (max-width: 720px) {
        .lp-steps { grid-template-columns: 1fr; }
        .lp-hero { padding: 26px 20px; }
        .lp-hero h1 { font-size: 1.55rem; }
        .lp-search { max-width: 100%; }
    }
</style>
@endpush

@section('content')
<section class="card lp-hero">
    <span class="lp-pill">Voucher Wi-Fi Instan</span>
    <h1>{{ config('shop.name') }}</h1>
    <p>{{ config('shop.tagline') }}</p>
    <div class="row">
        <a class="btn" href="#paket">Pilih paket</a>
        <a class="btn ghost" href="{{ route('check.form') }}">Cek sisa waktu</a>
    </div>
</section>

<section class="lp-section">
    <h2>Cara mendapatkan akses</h2>
    <ol class="lp-steps">
        <li class="card interactive">
            <span class="lp-step-num">1</span>
            <div><strong>Pilih paket</strong></div>
            <p class="muted" style="margin:4px 0 0;font-size:.88rem">Tentukan durasi akses internet yang kamu butuhkan.</p>
        </li>
        <li class="card interactive">
            <span class="lp-step-num">2</span>
            <div><strong>Bayar</strong></div>
            <p class="muted" style="margin:4px 0 0;font-size:.88rem">Transfer atau scan QRIS, lalu admin mengonfirmasi pembayaran.</p>
        </li>
        <li class="card interactive">
            <span class="lp-step-num">3</span>
            <div><strong>Terima voucher</strong></div>
            <p class="muted" style="margin:4px 0 0;font-size:.88rem">Kode muncul di halaman pesananmu. Masukkan di halaman login Wi-Fi.</p>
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
                <a class="btn block" href="{{ route('order.create', $p) }}">Pesan sekarang</a>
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
            <summary>Bisa dipakai di beberapa perangkat?</summary>
            <p>Satu voucher terkunci ke satu perangkat yang pertama kali memakainya.</p>
        </details>
        <details class="lp-faq">
            <summary>Bagaimana jika voucher belum muncul setelah bayar?</summary>
            <p>Admin perlu mengecek pembayaranmu lebih dulu. Halaman pesanan memperbarui diri otomatis @if (config('shop.contact_wa')) dan kamu bisa menghubungi admin lewat WhatsApp @endif.</p>
        </details>
        <details class="lp-faq">
            <summary>Bagaimana cara melihat sisa waktu?</summary>
            <p>Buka menu <a href="{{ route('check.form') }}">Cek sisa waktu</a> dan masukkan kode voucher.</p>
        </details>
    </div>
</section>

@if (config('shop.contact_wa'))
@php
    $waNumber = preg_replace('/\D/', '', config('shop.contact_wa'));   // buang +, spasi, strip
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
<script>
    // Filter paket instan
    (function () {
        var input = document.getElementById('pkg-filter');
        var cards = document.querySelectorAll('.lp-pkg-card');
        var empty = document.getElementById('pkg-empty');
        if (!input || !cards.length) return;

        input.addEventListener('input', function () {
            var q = input.value.trim().toLowerCase();
            var visible = 0;
            cards.forEach(function (card) {
                var match = card.getAttribute('data-search').indexOf(q) !== -1;
                card.classList.toggle('hidden', !match);
                if (match) visible++;
            });
            if (empty) empty.style.display = visible === 0 ? 'block' : 'none';
        });
    })();

    // Auto-close item FAQ lain saat salah satu dibuka
    (function () {
        var items = document.querySelectorAll('#faq-list details');
        items.forEach(function (el) {
            el.addEventListener('toggle', function () {
                if (!el.open) return;
                items.forEach(function (other) {
                    if (other !== el) other.removeAttribute('open');
                });
            });
        });
    })();
</script>
@endpush
