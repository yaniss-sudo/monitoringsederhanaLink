@extends('layouts.shop')

@section('title', 'Pesan ' . $package->name)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/order-create.css') }}">
@endpush

@section('content')
<div class="oc-wrap">
    <a class="oc-back" href="{{ route('landing') }}#paket">&larr; Kembali ke daftar paket</a>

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
        <label for="customer_name">Nama pemesan</label>
        <input id="customer_name" name="customer_name" type="text" value="{{ old('customer_name') }}" placeholder="Nama panggilan kamu" maxlength="80" autocomplete="name" autofocus required>
        @error('customer_name')<div class="err">{{ $message }}</div>@enderror

        <label for="customer_phone">Nomor WhatsApp</label>
        <input id="customer_phone" name="customer_phone" type="tel" inputmode="tel" value="{{ old('customer_phone') }}" placeholder="0812 3456 7890" maxlength="25" autocomplete="tel" required>
        <div id="phone-hint" class="muted oc-hint">Dipakai admin bila perlu menghubungi kamu soal pesanan ini.</div>
        @error('customer_phone')<div class="err">{{ $message }}</div>@enderror

        <button class="btn block oc-submit" id="submit-btn" type="submit">Buat pesanan</button>
    </form>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/order-create.js') }}"></script>
@endpush
