@extends('layouts.admin')

@section('title', 'Pesanan')

@push('styles')
<style>
    .proof-modal {
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.78);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 20px;
        z-index: 60;
    }

    .proof-modal.open {
        display: flex;
    }

    .proof-dialog {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 14px;
        max-width: 480px;
        width: 100%;
        padding: 18px;
    }

    .proof-dialog img {
        display: block;
        width: 100%;
        max-height: 65vh;
        object-fit: contain;
        border-radius: 10px;
        background: #0f1015;
        margin: 12px 0;
    }
</style>
@endpush

@section('content')
<div class="page-header">
    <h1>
        Pesanan
        @if ($pending > 0)
            <span class="badge pending">{{ $pending }} menunggu</span>
        @endif
    </h1>
</div>

<div class="tabs">
    @foreach (['pending' => 'Menunggu', 'paid' => 'Lunas', 'rejected' => 'Ditolak', 'all' => 'Semua'] as $key => $text)
        <a href="{{ route('admin.orders', ['status' => $key]) }}" class="{{ $filter === $key ? 'on' : '' }}">
            {{ $text }}
        </a>
    @endforeach
</div>

<div class="card table-scroll">
    <table>
        <thead>
            <tr>
                <th>Pesanan</th>
                <th>Paket</th>
                <th>Pelanggan</th>
                <th>Status &amp; Bukti</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        @forelse ($orders as $o)
            <tr>
                <td>
                    <strong>{{ $o->code }}</strong><br>
                    <span class="muted">{{ $o->created_at->format('d M Y, H:i') }}</span>
                </td>
                <td>
                    <strong>{{ $o->package_name }}</strong><br>
                    <span class="muted">{{ $o->durationLabel() }} &middot; {{ $o->priceLabel() }}</span>
                </td>
                <td>
                    <div>{{ $o->customer_name }}</div>
                    <a href="https://wa.me/{{ $o->customer_phone }}" target="_blank" style="color:var(--accent);text-decoration:none;font-size:0.85rem;">
                        {{ $o->customer_phone }} &nearr;
                    </a>
                </td>
                <td>
                    <span class="badge {{ $o->status }}">{{ $o->statusLabel() }}</span>

                    @if ($o->proof_path)
                        <div style="margin-top:6px;">
                            <button type="button"
                                    class="btn small ghost"
                                    onclick="openProofModal('{{ asset('storage/' . $o->proof_path) }}', '{{ $o->code }} — {{ $o->priceLabel() }}')">
                                Lihat Bukti
                            </button>
                        </div>
                    @endif

                    @if ($o->voucher_code)
                        <div style="margin-top:6px;">
                            <span class="muted">Voucher:</span>
                            <code style="background:var(--surface-alt);color:var(--text);border:1px solid var(--border);padding:2px 6px;border-radius:5px;font-weight:600;">{{ $o->voucher_code }}</code>
                        </div>
                    @endif
                    @if ($o->voucher_error)
                        <div class="err">{{ $o->voucher_error }}</div>
                    @endif
                </td>
                <td>
                    <div class="row">
                        @if ($o->status === 'pending')
                            <form method="POST" action="{{ route('admin.orders.confirm', $o) }}" style="margin:0;">
                                @csrf
                                <button class="btn small" type="submit">Sudah dibayar</button>
                            </form>
                            <form method="POST" action="{{ route('admin.orders.reject', $o) }}" style="margin:0;"
                                  onsubmit="return confirm('Tolak pesanan {{ $o->code }}?')">
                                @csrf
                                <button class="btn small bad" type="submit">Tolak</button>
                            </form>
                        @elseif ($o->status === 'paid' && !$o->voucher_code)
                            <form method="POST" action="{{ route('admin.orders.retry', $o) }}" style="margin:0;">
                                @csrf
                                <button class="btn small" type="submit">Terbitkan ulang</button>
                            </form>
                        @else
                            <span class="muted">&mdash;</span>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="muted" style="text-align:center;padding:32px;">
                    Tidak ada pesanan pada kategori ini.
                </td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div style="margin-top:16px;">
    {{ $orders->links() }}
</div>

<div class="proof-modal" id="proof-modal" onclick="if(event.target===this) closeProofModal()">
    <div class="proof-dialog">
        <div class="row" style="justify-content:space-between;">
            <strong id="proof-modal-title">Bukti Transfer</strong>
            <button type="button" class="btn small ghost" onclick="closeProofModal()">Tutup</button>
        </div>
        <img id="proof-modal-img" src="" alt="Bukti transfer pelanggan">
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openProofModal(src, title) {
        document.getElementById('proof-modal-img').src = src;
        document.getElementById('proof-modal-title').textContent = 'Bukti Transfer: ' + title;
        document.getElementById('proof-modal').classList.add('open');
    }

    function closeProofModal() {
        document.getElementById('proof-modal').classList.remove('open');
    }
</script>
@endpush
