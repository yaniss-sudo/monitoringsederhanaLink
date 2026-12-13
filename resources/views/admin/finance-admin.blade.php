@extends('layouts.admin')

@section('title', 'Rekap Keuangan Pengelola')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-orders.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-packages.css') }}">
@endpush

@section('content')
<div class="page-header">
    <h1>Rekap Keuangan &amp; Mitra Kasir wids-shop</h1>
</div>

<div class="card ap-add-card">
    <div class="grid">
        <div>
            <span class="muted">Total Setoran Stok dari Mitra Kasir (Grosir)</span>
            <div class="price" style="color:#4ade80;">Rp {{ number_format($totalWholesaleIncome, 0, ',', '.') }}</div>
        </div>
        <div>
            <span class="muted">Total Omzet Penjualan di Lapangan (Ritel)</span>
            <div class="price">Rp {{ number_format($totalRetailTurnover, 0, ',', '.') }}</div>
        </div>
        <div>
            <span class="muted">Jumlah Mitra Kasir Terdaftar</span>
            <div class="price">{{ $cashiers->count() }} Mitra</div>
        </div>
    </div>
</div>

<div class="card table-scroll">
    <table>
        <thead>
            <tr>
                <th>Mitra Kasir</th>
                <th>Node Penugasan</th>
                <th>Status</th>
                <th>Sisa Stok Kuota</th>
                <th>Setoran ke Pengelola</th>
                <th>Omzet Ritel Node</th>
            </tr>
        </thead>
        <tbody>
        @forelse ($cashiers as $c)
            <tr>
                <td>
                    <strong>{{ $c->name }}</strong><br>
                    <span class="muted">{{ $c->email }} &middot; {{ $c->phone }}</span>
                </td>
                <td><strong>{{ $c->node_name ?? 'Belum ditetapkan' }}</strong></td>
                <td>
                    <span class="badge {{ $c->status === 'active' ? 'paid' : ($c->status === 'pending' ? 'pending' : 'rejected') }}">
                        {{ strtoupper($c->status) }}
                    </span>
                </td>
                <td>
                    @forelse ($c->stocks as $st)
                        <div style="font-size:12px;">{{ $st->package?->name }}: <strong>{{ $st->remaining_qty }}x</strong></div>
                    @empty
                        <span class="muted">0</span>
                    @endforelse
                </td>
                <td><strong>Rp {{ number_format($c->wholesale_paid, 0, ',', '.') }}</strong></td>
                <td>Rp {{ number_format($c->retail_sales, 0, ',', '.') }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted ao-empty">Belum ada data mitra kasir.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
