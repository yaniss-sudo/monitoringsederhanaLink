@extends('layouts.admin')

@section('title', 'Kelola Paket')

@section('content')
<div class="page-header">
    <h1>Kelola Paket</h1>
</div>

<form class="card" method="POST" action="{{ route('admin.packages.store') }}" style="margin-bottom:24px;">
    @csrf
    <h2>Tambah Paket Baru</h2>
    <div class="grid">
        <div>
            <label for="new_name">Nama Paket</label>
            <input id="new_name" type="text" name="name" placeholder="Contoh: Paket 3 Jam" maxlength="60" required>
        </div>
        <div>
            <label for="new_duration">Durasi (menit)</label>
            <input id="new_duration" type="number" name="duration_minutes" placeholder="180" min="5" max="10080" required>
        </div>
        <div>
            <label for="new_price">Harga (Rp)</label>
            <input id="new_price" type="number" name="price" placeholder="5000" min="0" max="10000000" required>
        </div>
        <div>
            <label for="new_order">Urutan Tampil</label>
            <input id="new_order" type="number" name="sort_order" min="0" max="999" value="0">
        </div>
    </div>

    <div>
        <label for="new_desc">Deskripsi (opsional)</label>
        <input id="new_desc" type="text" name="description" placeholder="Keterangan singkat paket" maxlength="160">
    </div>

    @if ($errors->any())
        <div class="err">{{ $errors->first() }}</div>
    @endif

    <div class="row" style="margin-top:14px;justify-content:space-between;">
        <button class="btn" type="submit">+ Tambah Paket</button>
        <span class="muted">Durasi 5 menit sampai 10.080 menit (7 hari), sesuai batas dasbor WIDS.</span>
    </div>
</form>

@forelse ($packages as $p)
    <div class="card" style="margin-bottom:14px;">
        <form id="update-pkg-{{ $p->id }}" method="POST" action="{{ route('admin.packages.update', $p) }}">
            @csrf
            @method('PUT')
            <div class="grid">
                <div>
                    <label>Nama Paket</label>
                    <input type="text" name="name" value="{{ $p->name }}" maxlength="60" required>
                </div>
                <div>
                    <label>Durasi (menit)</label>
                    <input type="number" name="duration_minutes" value="{{ $p->duration_minutes }}" min="5" max="10080" required>
                </div>
                <div>
                    <label>Harga (Rp)</label>
                    <input type="number" name="price" value="{{ $p->price }}" min="0" max="10000000" required>
                </div>
                <div>
                    <label>Urutan Tampil</label>
                    <input type="number" name="sort_order" value="{{ $p->sort_order }}" min="0" max="999">
                </div>
            </div>

            <div>
                <label>Deskripsi</label>
                <input type="text" name="description" value="{{ $p->description }}" maxlength="160">
            </div>
        </form>

        <div class="row" style="margin-top:14px;justify-content:space-between;border-top:1px solid var(--border);padding-top:12px;">
            <div class="row">
                <span class="badge {{ $p->is_active ? 'paid' : 'rejected' }}">
                    {{ $p->is_active ? 'Tampil' : 'Disembunyikan' }}
                </span>
                <span class="muted">{{ $p->durationLabel() }} &middot; {{ $p->priceLabel() }}</span>
            </div>

            <div class="row">
                <button class="btn small" type="submit" form="update-pkg-{{ $p->id }}">Simpan</button>

                <form method="POST" action="{{ route('admin.packages.toggle', $p) }}" style="margin:0;">
                    @csrf
                    @method('PATCH')
                    <button class="btn small ghost" type="submit">
                        {{ $p->is_active ? 'Sembunyikan' : 'Tampilkan' }}
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.packages.destroy', $p) }}" style="margin:0;"
                      onsubmit="return confirm('Hapus paket {{ $p->name }}? Riwayat pesanan tetap tersimpan.')">
                    @csrf
                    @method('DELETE')
                    <button class="btn small bad" type="submit">Hapus</button>
                </form>
            </div>
        </div>
    </div>
@empty
    <div class="card" style="text-align:center;padding:32px;">
        <span class="muted">Belum ada paket. Silakan tambahkan paket baru di atas.</span>
    </div>
@endforelse
@endsection
