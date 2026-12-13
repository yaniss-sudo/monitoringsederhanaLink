@extends('layouts.admin')

@section('title', 'Stok & Request Voucher')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-orders.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-packages.css') }}">
@endpush

@section('content')
<div class="page-header">
    <h1>{{ auth()->user()->isAdmin() ? 'Pengajuan Stok Voucher dari Kasir' : 'Stok & Request Kuota Voucher' }}</h1>
</div>

@if (auth()->user()->isCashier())
    {{-- Sisa Stok Kuota Kasir Saat Ini --}}
    <div class="card ap-add-card">
        <h2>Sisa Kuota Voucher Anda ({{ auth()->user()->node_name }})</h2>
        <div class="grid">
            @foreach ($packages as $pkg)
                @php $qty = $myStocks->get($pkg->id)?->remaining_qty ?? 0; @endphp
                <div class="card" style="padding:12px;">
                    <div class="muted">{{ $pkg->name }} ({{ $pkg->priceLabel() }})</div>
                    <strong style="font-size:1.3rem;">{{ $qty }} voucher</strong>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Form Pengajuan Stok Baru oleh Kasir --}}
    <form class="card ap-add-card" method="POST" action="{{ route('admin.stocks.store') }}" enctype="multipart/form-data">
        @csrf
        <h2>Ajukan Request Voucher ke Admin Pengelola</h2>
        <div class="grid">
            <div>
                <label for="req_pkg">Pilih Paket</label>
                <select id="req_pkg" name="package_id" required>
                    @foreach ($packages as $pkg)
                        <option value="{{ $pkg->id }}">{{ $pkg->name }} — {{ $pkg->priceLabel() }} / voucher</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="req_qty">Jumlah Voucher Diminta</label>
                <input id="req_qty" type="number" name="requested_qty" min="1" max="500" value="10" required>
            </div>
            <div>
                <label for="req_paid">Nominal Sudah Ditransfer (Rp)</label>
                <input id="req_paid" type="number" name="total_paid" min="0" placeholder="50000" required>
            </div>
            <div>
                <label for="req_proof">Upload Bukti Transfer</label>
                <input id="req_proof" type="file" name="proof" accept="image/jpeg,image/png,image/webp" required>
            </div>
        </div>
        <div class="row ap-add-foot">
            <button type="submit" class="btn small">Kirim Pengajuan &amp; Bukti Bayar</button>
            <span class="muted">Admin Pengelola akan memberikan jumlah voucher sesuai nominal yang masuk.</span>
        </div>
    </form>
@endif

<div class="card table-scroll">
    <table>
        <thead>
            <tr>
                <th>Kode Nota</th>
                <th>Mitra Kasir &amp; Node</th>
                <th>Paket</th>
                <th>Diminta vs Disetujui</th>
                <th>Nominal Dibayar</th>
                <th>Bukti &amp; Status</th>
                @if (auth()->user()->isAdmin())
                    <th>Persetujuan Pengelola</th>
                @endif
            </tr>
        </thead>
        <tbody>
        @forelse ($requests as $r)
            <tr>
                <td>
                    <strong>{{ $r->code }}</strong><br>
                    <span class="muted">{{ $r->created_at->format('d M Y, H:i') }}</span>
                </td>
                <td>
                    <strong>{{ $r->cashier?->name ?? '-' }}</strong><br>
                    <span class="muted">{{ $r->cashier?->node_name ?? '-' }}</span>
                </td>
                <td>
                    <strong>{{ $r->package_name }}</strong><br>
                    <span class="muted">Harga satuan: Rp {{ number_format($r->unit_price, 0, ',', '.') }}</span>
                </td>
                <td>
                    <div>Diminta: <strong>{{ $r->requested_qty }}x</strong></div>
                    @if ($r->approved_qty !== null)
                        <div style="color:#4ade80;">Diberikan: <strong>{{ $r->approved_qty }}x</strong></div>
                    @endif
                </td>
                <td><strong>{{ $r->totalPaidLabel() }}</strong></td>
                <td>
                    <span class="badge {{ $r->status === 'approved' ? 'paid' : ($r->status === 'rejected' ? 'rejected' : 'pending') }}">
                        {{ $r->status === 'approved' ? 'Disetujui' : ($r->status === 'rejected' ? 'Ditolak' : 'Menunggu') }}
                    </span>
                    @if ($r->proof_path)
                        <div class="ao-sub-block">
                            <button type="button" class="btn small ghost"
                                    data-proof-src="{{ asset('storage/' . $r->proof_path) }}"
                                    data-proof-title="Bukti Transfer {{ $r->code }} — {{ $r->totalPaidLabel() }}">
                                Lihat Bukti
                            </button>
                        </div>
                    @endif
                    @if ($r->admin_note)
                        <div class="muted" style="font-size:12px;margin-top:4px;">Catatan: {{ $r->admin_note }}</div>
                    @endif
                </td>
                @if (auth()->user()->isAdmin())
                    <td>
                        @if ($r->status === 'pending')
                            <form method="POST" action="{{ route('admin.stocks.approve', $r) }}" style="display:flex;flex-direction:column;gap:6px;min-width:190px;">
                                @csrf
                                <label style="font-size:11px;">Jumlah Voucher Diberikan:</label>
                                <input type="number" name="approved_qty" value="{{ $r->requested_qty }}" min="1" max="1000" required>
                                <label style="font-size:11px;">Nominal Diterima (Rp):</label>
                                <input type="number" name="total_paid" value="{{ $r->total_paid }}" min="0" required>
                                <input type="text" name="admin_note" placeholder="Catatan (opsional)">
                                <div class="row">
                                    <button type="submit" class="btn small">Setujui &amp; Kirim Stok</button>
                                </div>
                            </form>
                            <form method="POST" action="{{ route('admin.stocks.reject', $r) }}" style="margin-top:6px;"
                                  data-confirm="Tolak pengajuan stok {{ $r->code }}?">
                                @csrf
                                <button type="submit" class="btn small bad">Tolak</button>
                            </form>
                        @else
                            <span class="muted">Oleh {{ $r->approver?->name ?? 'Admin' }}</span>
                        @endif
                    </td>
                @endif
            </tr>
        @empty
            <tr>
                <td colspan="7" class="muted ao-empty">Belum ada riwayat pengajuan stok voucher.</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="ao-pagination">{{ $requests->links() }}</div>

<div class="proof-modal" id="proof-modal">
    <div class="proof-dialog">
        <div class="row proof-dialog-head">
            <strong id="proof-modal-title" class="proof-dialog-title">Bukti Transfer</strong>
            <button type="button" id="proof-modal-close" class="btn small ghost">Tutup</button>
        </div>
        <img id="proof-modal-img" src="" alt="Bukti transfer">
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-orders.js') }}"></script>
@endpush
