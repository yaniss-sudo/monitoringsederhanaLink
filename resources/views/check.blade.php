@extends('layouts.shop')

@section('title', 'Cek sisa waktu voucher')

@push('styles')
<style>
    .ck-input {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace !important;
        font-size: 1.08rem !important;
        font-weight: 700;
        letter-spacing: 0.1em;
        text-transform: uppercase;
    }

    .ck-history {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 12px;
    }

    .ck-chip {
        background: rgba(255, 255, 255, 0.06);
        border: 1px solid var(--border);
        color: #D1D5DB;
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 0.78rem;
        padding: 4px 10px;
        border-radius: 999px;
        cursor: pointer;
    }

    .ck-chip:hover {
        background: rgba(255, 255, 255, 0.12);
        color: #FFFFFF;
    }

    .ck-result-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding-bottom: 14px;
        border-bottom: 1px solid var(--border);
    }

    .ck-code {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 1.08rem;
        font-weight: 700;
        letter-spacing: 0.06em;
        color: #F9FAFB;
    }

    .ck-live-clock {
        display: inline-block;
        margin-top: 8px;
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 0.9rem;
        color: var(--ok);
        background: var(--ok-bg);
        border: 1px solid var(--ok-border);
        padding: 3px 10px;
        border-radius: 8px;
    }
</style>
@endpush

@section('content')
<div style="max-width:480px;margin:0 auto">
    <h1>Cek sisa waktu</h1>
    <p class="muted" style="margin-bottom:18px">Masukkan kode voucher untuk melihat status dan sisa durasinya.</p>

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

        <div id="ck-history" class="ck-history" style="display:none"></div>

        <button class="btn block" type="submit" style="margin-top:16px">Cek Status Voucher</button>
    </form>

    @if ($result)
        @php
            $label = ['unused' => 'Belum dipakai', 'active' => 'Sedang aktif', 'expired' => 'Sudah habis'][$result['status']] ?? $result['status'];
        @endphp
        <div class="card" style="margin-top:16px">
            <div class="ck-result-head">
                <span class="ck-code">{{ $result['code'] }}</span>
                <span class="badge {{ $result['status'] }}">{{ $label }}</span>
            </div>

            @if ($result['status'] === 'active')
                <div class="price" style="margin-top:14px">{{ \App\Support\Format::remaining((int) $result['remaining_seconds']) }}</div>
                <div id="live-remaining" class="ck-live-clock" data-seconds="{{ (int) $result['remaining_seconds'] }}"></div>
                <p class="muted" style="margin-top:8px;margin-bottom:0;font-size:.88rem">
                    tersisa @if (!empty($result['expires_at'])) &middot; berakhir {{ \Illuminate\Support\Carbon::parse($result['expires_at'])->timezone(config('app.timezone'))->translatedFormat('d M Y H:i') }}@endif
                </p>
            @elseif ($result['status'] === 'unused')
                <p style="margin-top:14px;margin-bottom:0;font-size:.93rem;color:#D1D5DB">
                    Voucher berlaku <strong style="color:#FFFFFF">{{ \App\Support\Format::duration((int) $result['duration_minutes']) }}</strong> dan belum mulai dihitung. Waktu berjalan saat kode pertama dipakai login.
                </p>
            @else
                <p style="margin-top:14px;margin-bottom:0;font-size:.93rem;color:#D1D5DB">
                    Masa aktif voucher ini sudah habis. <a href="{{ route('landing') }}#paket" style="font-weight:600;text-decoration:none">Beli paket baru &rarr;</a>
                </p>
            @endif
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    (function () {
        var input = document.getElementById('code');
        var form = document.getElementById('check-form');
        var historyWrap = document.getElementById('ck-history');

        // Otomatis kapital & hapus spasi saat mengetik
        input.addEventListener('input', function () {
            var pos = input.selectionStart;
            input.value = input.value.toUpperCase().replace(/\s+/g, '');
            input.setSelectionRange(pos, pos);
        });

        // Simpan riwayat 3 kode terakhir di localStorage
        function getHistory() {
            try { return JSON.parse(localStorage.getItem('wids_checked_codes') || '[]'); }
            catch (e) { return []; }
        }

        function saveHistory(code) {
            if (!code) return;
            var list = getHistory().filter(function (c) { return c !== code; });
            list.unshift(code);
            try { localStorage.setItem('wids_checked_codes', JSON.stringify(list.slice(0, 3))); }
            catch (e) {}
        }

        @if (!empty($result['code']))
            saveHistory(@json($result['code']));
        @endif

        form.addEventListener('submit', function () {
            saveHistory(input.value.trim());
        });

        var recent = getHistory();
        if (recent.length) {
            historyWrap.style.display = 'flex';
            var label = document.createElement('span');
            label.className = 'muted';
            label.style.fontSize = '0.78rem';
            label.textContent = 'Terakhir:';
            historyWrap.appendChild(label);

            recent.forEach(function (c) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'ck-chip';
                btn.textContent = c;
                btn.addEventListener('click', function () {
                    input.value = c;
                    form.submit();
                });
                historyWrap.appendChild(btn);
            });
        }

        // Hitung mundur detik langsung untuk voucher aktif
        var clock = document.getElementById('live-remaining');
        if (clock) {
            var sec = parseInt(clock.getAttribute('data-seconds'), 10);
            function renderClock() {
                if (sec <= 0) {
                    clock.textContent = '00:00:00 (Habis)';
                    return;
                }
                var h = Math.floor(sec / 3600);
                var m = Math.floor((sec % 3600) / 60);
                var s = sec % 60;
                clock.textContent =
                    String(h).padStart(2, '0') + ':' +
                    String(m).padStart(2, '0') + ':' +
                    String(s).padStart(2, '0');
                sec--;
            }
            renderClock();
            setInterval(renderClock, 1000);
        }
    })();
</script>
@endpush
