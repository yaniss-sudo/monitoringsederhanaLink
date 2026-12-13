@extends('layouts.shop')

@section('title', 'Pesan ' . $package->name)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/order-create.css') }}">
@endpush

@section('content')
<div class="oc-wrap">
    <a class="oc-back" href="{{ route('landing', array_filter(['node' => $selectedNode])) }}#paket">&larr; Kembali ke daftar paket</a>

    <h1>Pesan voucher</h1>
    <p class="muted oc-sub">Lengkapi data di bawah untuk membuat kode pesanan.</p>

    <div class="card oc-pkg">
        <div class="row oc-pkg-top">
            <div>
                <div class="oc-pkg-kicker">Paket dipilih</div>
                <strong class="oc-pkg-name">{{ $package->name }}</strong>
            </div>
            <span class="badge unused">{{ $package->durationLabel() }}</span>
        </div>
        <div class="price oc-pkg-price">{{ $package->priceLabel() }}</div>
    </div>

    <div id="autofill-banner" class="card oc-autofill">
        <div class="row oc-autofill-row">
            <span class="oc-autofill-text">Gunakan data pesanan sebelumnya?</span>
            <button type="button" id="autofill-btn" class="btn small ghost">Isi otomatis</button>
        </div>
    </div>

    <form class="card" id="order-form" method="POST" action="{{ route('order.store', $package) }}">
        @csrf

        <label for="node_code">Lokasi WiFi (Node)</label>
        <select id="node_code" name="node_code" required>
            <option value="" data-stock="">-- Pilih Lokasi WiFi --</option>
            @forelse ($nodes as $node)
                @php $stock = (int) ($node['stock'] ?? 0); @endphp
                <option value="{{ $node['code'] }}"
                    data-stock="{{ $stock }}"
                    {{ (old('node_code') ?? $selectedNode) === $node['code'] ? 'selected' : '' }}>
                    {{ $node['name'] }} — {{ $stock > 0 ? "Stok: {$stock} voucher" : 'Stok Habis' }}
                </option>
            @empty
                <option value="" data-stock="0" disabled>Lokasi node tidak tersedia (WIDS offline)</option>
            @endforelse
        </select>

        <div id="node-stock-status" class="oc-hint" style="margin-top:6px;font-weight:600;display:none;"></div>
        <div class="muted oc-hint">Voucher hanya dapat digunakan di lokasi WiFi (Node) yang kamu pilih.</div>
        @error('node_code')<div class="err">{{ $message }}</div>@enderror

        <label for="customer_name">Nama pemesan</label>
        <input id="customer_name" name="customer_name" type="text" value="{{ old('customer_name') }}" placeholder="Nama panggilan kamu" maxlength="80" autocomplete="name" autofocus required>
        @error('customer_name')<div class="err">{{ $message }}</div>@enderror

        <label for="customer_phone">Nomor WhatsApp</label>
        <input id="customer_phone" name="customer_phone" type="tel" inputmode="tel" value="{{ old('customer_phone') }}" placeholder="0812 3456 7890" maxlength="25" autocomplete="tel" required>
        <div id="phone-hint" class="muted oc-hint">Dipakai admin/kasir bila perlu menghubungi kamu soal pesanan ini.</div>
        @error('customer_phone')<div class="err">{{ $message }}</div>@enderror

        <button class="btn block oc-submit" id="submit-btn" type="submit" {{ empty($nodes) ? 'disabled' : '' }}>Buat pesanan</button>
    </form>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/order-create.js') }}"></script>
    <script>
    (function () {
        const selectEl = document.getElementById('node_code');
        const statusEl = document.getElementById('node-stock-status');
        const submitEl = document.getElementById('submit-btn');

        function updateStockIndicator() {
            if (!selectEl || !statusEl || !submitEl) return;

            const opt = selectEl.options[selectEl.selectedIndex];
            const rawStock = opt ? opt.getAttribute('data-stock') : '';

            if (rawStock === null || rawStock === '') {
                statusEl.style.display = 'none';
                submitEl.disabled = false;
                submitEl.textContent = 'Buat pesanan';
                return;
            }

            const stock = parseInt(rawStock, 10) || 0;
            statusEl.style.display = 'block';

            if (stock > 0) {
                statusEl.style.color = '#4ade80';
                statusEl.textContent = 'Tersedia ' + stock + ' voucher di lokasi ini.';
                submitEl.disabled = false;
                submitEl.textContent = 'Buat pesanan';
            } else {
                statusEl.style.color = '#f87171';
                statusEl.textContent = 'Stok voucher habis di lokasi ini. Silakan pilih lokasi WiFi lain.';
                submitEl.disabled = true;
                submitEl.textContent = 'Stok habis di lokasi ini';
            }
        }

        if (selectEl) {
            selectEl.addEventListener('change', updateStockIndicator);
            updateStockIndicator();
        }
    })();
    </script>
@endpush
