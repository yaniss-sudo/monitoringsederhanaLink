@extends('layouts.admin')

@section('title', 'Laporan Keuangan Kasir')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-orders.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-packages.css') }}">
@endpush

@section('content')
<div class="page-header">
    <h1>Buku Kas Mitra — {{ auth()->user()->node_name }}</h1>
</div>

<div class="card ap-add-card">
    <div class="grid">
        <div>
            <span class="muted">Total Pemasukan (Penjualan Voucher)</span>
            <div class="price" style="color:#4ade80;">Rp {{ number_format($totalIncome, 0, ',', '.') }}</div>
        </div>
        <div>
            <span class="muted">Total Pengeluaran (Beli Stok ke Pengelola)</span>
            <div class="price" style="color:#f87171;">Rp {{ number_format($totalExpense, 0, ',', '.') }}</div>
        </div>
        <div>
            <span class="muted">Selisih Bersih (Pemasukan - Pengeluaran)</span>
            <div class="price">Rp {{ number_format($netProfit, 0, ',', '.') }}</div>
        </div>
    </div>
</div>

<div class="card table-scroll" style="margin-bottom:20px;">
    <h2 style="padding:14px 16px 0;">Riwayat Pemasukan (Voucher Terjual)</h2>
    <table>
        <thead>
            <tr>
                <th>Waktu &amp; Kode</th>
                <th>Paket &amp; Voucher</th>
                <th>Pelanggan</th>
                <th>Nominal Masuk</th>
            </tr>
        </thead>
        <tbody>
        @forelse ($incomeOrders as $o)
            <tr>
                <td><strong>{{ $o->code }}</strong><br><span class="muted">{{ $o->paid_at?->format('d M Y, H:i') }}</span></td>
                <td>{{ $o->package_name }} &middot; <code>{{ $o->voucher_code }}</code></td>
                <td>{{ $o->customer_name }}</td>
                <td style="color:#4ade80;"><strong>+ {{ $o->priceLabel() }}</strong></td>
            </tr>
        @empty
            <tr><td colspan="4" class="muted ao-empty">Belum ada pemasukan penjualan voucher.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card table-scroll">
    <h2 style="padding:14px 16px 0;">Riwayat Pengeluaran (Pembelian Kuota Stok)</h2>
    <table>
        <thead>
            <tr>
                <th>Waktu &amp; Nota</th>
                <th>Paket &amp; Jumlah Disetujui</th>
                <th>Nominal Keluar</th>
            </tr>
        </thead>
        <tbody>
        @forelse ($expenseRequests as $ex)
            <tr>
                <td><strong>{{ $ex->code }}</strong><br><span class="muted">{{ $ex->approved_at?->format('d M Y, H:i') }}</span></td>
                <td>{{ $ex->package_name }} ({{ $ex->approved_qty }} voucher)</td>
                <td style="color:#f87171;"><strong>- {{ $ex->totalPaidLabel() }}</strong></td>
            </tr>
        @empty
            <tr><td colspan="3" class="muted ao-empty">Belum ada pengeluaran pembelian stok.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
