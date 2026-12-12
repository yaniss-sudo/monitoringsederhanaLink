@extends('layouts.admin')

@section('title', 'Pesanan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-orders.css') }}">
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
                    <strong class="ao-code">{{ $o->code }}</strong><br>
                    <span class="muted">{{ $o->created_at->format('d M Y, H:i') }}</span>
                </td>
                <td>
                    <strong class="ao-pkg-name">{{ $o->package_name }}</strong><br>
                    <span class="muted">{{ $o->durationLabel() }} &middot; {{ $o->priceLabel() }}</span>
                </td>
                <td>
                    <div class="ao-cust-name">{{ $o->customer_name }}</div>
                    <a href="https://wa.me/{{ $o->customer_phone }}" target="_blank" rel="noopener" class="ao-wa-link">
                        {{ $o->customer_phone }} &nearr;
                    </a>
                </td>
                <td>
                    <span class="badge {{ $o->status }}">{{ $o->statusLabel() }}</span>

                    @if ($o->proof_path)
                        <div class="ao-sub-block">
                            <button type="button"
                                    class="btn small ghost"
                                    data-proof-src="{{ asset('storage/' . $o->proof_path) }}"
                                    data-proof-title="{{ $o->code }} — {{ $o->priceLabel() }}">
                                Lihat Bukti
                            </button>
                        </div>
                    @endif

                    @if ($o->voucher_code)
                        <div class="ao-sub-block">
                            <span class="muted">Voucher:</span>
                            <code class="ao-voucher-code" data-copy-voucher="{{ $o->voucher_code }}" title="Klik untuk menyalin">{{ $o->voucher_code }}</code>
                        </div>
                    @endif
                    @if ($o->voucher_error)
                        <div class="err">{{ $o->voucher_error }}</div>
                    @endif
                </td>
                <td>
                    <div class="row">
                        @if ($o->status === 'pending')
                            <form method="POST" action="{{ route('admin.orders.confirm', $o) }}" class="ao-inline-form">
                                @csrf
                                <button class="btn small" type="submit">Sudah dibayar</button>
                            </form>
                            <form method="POST"
                                  action="{{ route('admin.orders.reject', $o) }}"
                                  class="ao-inline-form"
                                  data-confirm="Tolak pesanan {{ $o->code }}?">
                                @csrf
                                <button class="btn small bad" type="submit">Tolak</button>
                            </form>
                        @elseif ($o->status === 'paid' && !$o->voucher_code)
                            <form method="POST" action="{{ route('admin.orders.retry', $o) }}" class="ao-inline-form">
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
                <td colspan="5" class="muted ao-empty">
                    Tidak ada pesanan pada kategori ini.
                </td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="ao-pagination">
    {{ $orders->links() }}
</div>

<div class="proof-modal" id="proof-modal">
    <div class="proof-dialog">
        <div class="row proof-dialog-head">
            <strong id="proof-modal-title" class="proof-dialog-title">Bukti Transfer</strong>
            <button type="button" id="proof-modal-close" class="btn small ghost">Tutup</button>
        </div>
        <img id="proof-modal-img" src="" alt="Bukti transfer pelanggan">
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-orders.js') }}"></script>
@endpush
