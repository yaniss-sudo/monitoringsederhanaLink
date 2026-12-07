@extends('layouts.shop')

@section('title', 'Pesan ' . $package->name)

@section('content')
<div style="max-width:480px;margin:0 auto">
    <p style="margin-bottom:14px">
        <a href="{{ route('landing') }}#paket" style="text-decoration:none;font-size:.9rem;font-weight:500">&larr; Kembali ke daftar paket</a>
    </p>

    <h1>Pesan voucher</h1>
    <p class="muted" style="margin-bottom:18px">Lengkapi data di bawah untuk membuat kode pesanan.</p>

    <div class="card" style="margin-bottom:16px;background:rgba(59,130,246,0.08);border-color:rgba(96,165,250,0.28)">
        <div class="row" style="justify-content:space-between">
            <div>
                <div class="muted" style="font-size:.76rem;text-transform:uppercase;letter-spacing:.05em;font-weight:700">Paket dipilih</div>
                <strong style="font-size:1.08rem">{{ $package->name }}</strong>
            </div>
            <span class="badge unused">{{ $package->durationLabel() }}</span>
        </div>
        <div class="price" style="margin-top:8px">{{ $package->priceLabel() }}</div>
    </div>

    <div id="autofill-banner" class="card" style="display:none;margin-bottom:16px;padding:12px 16px">
        <div class="row" style="justify-content:space-between">
            <span style="font-size:.86rem;color:#D1D5DB">Gunakan data pesanan sebelumnya?</span>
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
        <div id="phone-hint" class="muted" style="font-size:.83rem;margin-top:6px">Dipakai admin bila perlu menghubungi kamu soal pesanan ini.</div>
        @error('customer_phone')<div class="err">{{ $message }}</div>@enderror

        <button class="btn block" id="submit-btn" type="submit" style="margin-top:20px">Buat pesanan</button>
    </form>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        var form = document.getElementById('order-form');
        var nameInput = document.getElementById('customer_name');
        var phoneInput = document.getElementById('customer_phone');
        var phoneHint = document.getElementById('phone-hint');
        var submitBtn = document.getElementById('submit-btn');
        var banner = document.getElementById('autofill-banner');
        var autofillBtn = document.getElementById('autofill-btn');

        // Tawarkan autofill jika ada riwayat di browser
        try {
            var saved = JSON.parse(localStorage.getItem('wids_customer') || 'null');
            if (saved && saved.name && saved.phone && !nameInput.value && !phoneInput.value) {
                banner.style.display = 'block';
                autofillBtn.addEventListener('click', function () {
                    nameInput.value = saved.name;
                    phoneInput.value = saved.phone;
                    phoneInput.dispatchEvent(new Event('input'));
                    banner.style.display = 'none';
                    window.showToast('Data pelanggan terisi ✓');
                });
            }
        } catch (e) {}

        // Pratinjau format nomor WhatsApp
        phoneInput.addEventListener('input', function () {
            var digits = phoneInput.value.replace(/\D/g, '');
            if (!digits) {
                phoneHint.textContent = 'Dipakai admin bila perlu menghubungi kamu soal pesanan ini.';
                return;
            }
            if (digits.startsWith('0')) digits = '62' + digits.slice(1);
            phoneHint.textContent = 'Format WhatsApp: +' + digits;
        });

        // Simpan data & cegah double-submit
        form.addEventListener('submit', function () {
            try {
                localStorage.setItem('wids_customer', JSON.stringify({
                    name: nameInput.value.trim(),
                    phone: phoneInput.value.trim()
                }));
            } catch (e) {}

            submitBtn.disabled = true;
            submitBtn.textContent = 'Membuat pesanan...';
        });
    })();
</script>
@endpush
