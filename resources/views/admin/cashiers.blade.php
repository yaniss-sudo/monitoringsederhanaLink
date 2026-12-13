@extends('layouts.admin')

@section('title', 'Mitra Kasir')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-orders.css') }}">
@endpush

@section('content')
<div class="page-header">
    <h1>Mitra Kasir &amp; Penempatan Node</h1>
</div>

<div class="card table-scroll">
    <table>
        <thead>
            <tr>
                <th>Identitas Mitra</th>
                <th>Kontak &amp; Alamat</th>
                <th>Berkas KYC</th>
                <th>Sisa Stok Voucher</th>
                <th>Status</th>
                <th>Penempatan Node (1 Kasir = 1 Node)</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        @forelse ($cashiers as $c)
            <tr>
                <td>
                    <strong>{{ $c->name }}</strong><br>
                    <span class="muted">NIK: {{ $c->nik ?? '-' }}</span>
                </td>
                <td>
                    <div>{{ $c->email }}</div>
                    <div class="muted">WA: {{ $c->phone ?? '-' }}</div>
                    <div class="muted" style="font-size:12px;">{{ $c->address ?? '-' }}</div>
                </td>
                <td>
                    <div class="row">
                        @if ($c->ktp_path)
                            <button type="button" class="btn small ghost"
                                    data-proof-src="{{ asset('storage/' . $c->ktp_path) }}"
                                    data-proof-title="KTP — {{ $c->name }} ({{ $c->nik }})">
                                Foto KTP
                            </button>
                        @endif
                        @if ($c->selfie_path)
                            <button type="button" class="btn small ghost"
                                    data-proof-src="{{ asset('storage/' . $c->selfie_path) }}"
                                    data-proof-title="Foto Diri — {{ $c->name }}">
                                Selfie
                            </button>
                        @endif
                    </div>
                </td>
                <td>
                    @forelse ($c->stocks as $st)
                        <div style="font-size:12px;">
                            {{ $st->package?->name ?? 'Paket' }}: <strong>{{ $st->remaining_qty }}x</strong>
                        </div>
                    @empty
                        <span class="muted">0 stok</span>
                    @endforelse
                </td>
                <td>
                    @if ($c->status === 'active')
                        <span class="badge paid">Aktif</span>
                    @elseif ($c->status === 'pending')
                        <span class="badge pending">Menunggu Verifikasi</span>
                    @else
                        <span class="badge rejected">Ditolak / Nonaktif</span>
                    @endif
                </td>
                <td>
                    <form id="approve-cashier-{{ $c->id }}" method="POST" action="{{ route('admin.cashiers.approve', $c) }}">
                        @csrf
                        <select name="node_code" required>
                            <option value="">-- Pilih 1 Node --</option>
                            @foreach ($nodes as $n)
                                @php
                                    $holder = $assignedMap->get($n['code']);
                                    $taken  = $holder && $holder !== $c->name;
                                @endphp
                                <option value="{{ $n['code'] }}"
                                    {{ $c->node_code === $n['code'] ? 'selected' : '' }}
                                    {{ $taken ? 'disabled' : '' }}>
                                    {{ $n['name'] }} {{ $taken ? "(Dipegang {$holder})" : '' }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                </td>
                <td>
                    <div class="row">
                        <button type="submit" form="approve-cashier-{{ $c->id }}" class="btn small">
                            {{ $c->status === 'active' ? 'Ganti Node' : 'Setujui' }}
                        </button>
                        @if ($c->status !== 'rejected')
                            <form method="POST" action="{{ route('admin.cashiers.reject', $c) }}"
                                  data-confirm="Nonaktifkan mitra kasir {{ $c->name }}? Node miliknya akan dilepas.">
                                @csrf
                                <button type="submit" class="btn small bad">
                                    {{ $c->status === 'pending' ? 'Tolak' : 'Nonaktifkan' }}
                                </button>
                            </form>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="muted ao-empty">Belum ada pendaftar mitra kasir.</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="proof-modal" id="proof-modal">
    <div class="proof-dialog">
        <div class="row proof-dialog-head">
            <strong id="proof-modal-title" class="proof-dialog-title">Berkas Identitas</strong>
            <button type="button" id="proof-modal-close" class="btn small ghost">Tutup</button>
        </div>
        <img id="proof-modal-img" src="" alt="Berkas KYC Mitra">
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-orders.js') }}"></script>
@endpush
