@extends('layouts.app')

@section('title', 'Kadaluarsa')
@section('page-title', 'Kadaluarsa')

@section('content')
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Produk Kadaluarsa</h1>
        <p class="text-secondary small mb-0">Tarik produk yang sudah kadaluarsa dari stok. Setiap penarikan tercatat di riwayat transaksi.</p>
    </div>
    @if($kadaluarsa->isNotEmpty())
        <form method="POST" action="{{ route('kadaluarsa.tarik-semua') }}"
              onsubmit="return confirm('Tarik semua {{ $kadaluarsa->count() }} batch kadaluarsa dari stok?')" class="m-0">
            @csrf
            <button type="submit" class="btn btn-danger">
                <i data-lucide="package-x" width="15" height="15"></i> Tarik Semua ({{ $kadaluarsa->count() }} batch)
            </button>
        </form>
    @endif
</div>

@if(session('error'))
    <div class="alert alert-danger py-2">{{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

<!-- Sudah kadaluarsa -->
<div class="card mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <span class="fw-bold">Sudah Kadaluarsa</span>
        <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis">{{ $kadaluarsa->count() }} batch</span>
    </div>
    @if($kadaluarsa->isEmpty())
        <div class="text-center text-secondary py-4 small">Tidak ada produk kadaluarsa di stok</div>
    @else
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Barang</th><th>Sisa</th><th>Kadaluarsa</th><th>Nilai (Harga Beli)</th><th style="min-width:300px">Tarik dari Stok</th></tr>
            </thead>
            <tbody>
                @foreach($kadaluarsa as $bt)
                <tr class="table-danger">
                    <td>
                        <div class="fw-semibold">{{ $bt->barang->nama_barang }}</div>
                        <div class="text-secondary mono" style="font-size:.7rem">{{ $bt->barang->kode_barang }}</div>
                    </td>
                    <td class="fw-bold text-nowrap">{{ $bt->sisa }} {{ $bt->barang->satuan }}</td>
                    <td class="text-nowrap">
                        {{ $bt->tanggal_kadaluarsa->format('d M Y') }}
                        <div class="text-danger" style="font-size:.7rem">lewat {{ abs((int) today()->diffInDays($bt->tanggal_kadaluarsa)) }} hari</div>
                    </td>
                    <td class="text-nowrap">
                        Rp {{ number_format($bt->sisa * $bt->harga_beli, 0, ',', '.') }}
                        <div class="text-secondary" style="font-size:.7rem">Rp {{ number_format($bt->harga_beli, 0, ',', '.') }}</div>
                    </td>
                    <td>
                        <form method="POST" action="{{ route('kadaluarsa.tarik', $bt) }}" class="d-flex gap-2 m-0"
                              onsubmit="return confirm('Tarik {{ $bt->sisa }} {{ $bt->barang->satuan }} {{ $bt->barang->nama_barang }} dari stok?')">
                            @csrf
                            <input type="text" name="keterangan" maxlength="150" class="form-control form-control-sm"
                                   placeholder="Catatan (opsional)">
                            <button type="submit" class="btn btn-sm btn-danger text-nowrap">Tarik</button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>

<!-- Akan kadaluarsa -->
<div class="card mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <span class="fw-bold">Akan Kadaluarsa (7 Hari)</span>
        <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis">{{ $akanKadaluarsa->count() }} batch</span>
    </div>
    @if($akanKadaluarsa->isEmpty())
        <div class="text-center text-secondary py-4 small">Tidak ada produk yang akan kadaluarsa dalam 7 hari</div>
    @else
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Barang</th><th>Sisa</th><th>Kadaluarsa</th></tr></thead>
            <tbody>
                @foreach($akanKadaluarsa as $bt)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $bt->barang->nama_barang }}</div>
                        <div class="text-secondary mono" style="font-size:.7rem">{{ $bt->barang->kode_barang }}</div>
                    </td>
                    <td class="text-nowrap">{{ $bt->sisa }} {{ $bt->barang->satuan }}</td>
                    <td>
                        @php $sisaHari = (int) today()->diffInDays($bt->tanggal_kadaluarsa, false); @endphp
                        <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis">
                            {{ $bt->tanggal_kadaluarsa->format('d M Y') }} · {{ $sisaHari == 0 ? 'hari ini' : $sisaHari . ' hari lagi' }}
                        </span>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white small text-secondary">Produk baru bisa ditarik setelah lewat tanggal kadaluarsa.</div>
    @endif
</div>

<!-- Riwayat penarikan -->
<div class="card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <span class="fw-bold">Riwayat Penarikan Kadaluarsa</span>
        <a href="{{ route('transaksi.index', ['jenis' => 'kadaluarsa']) }}" class="btn btn-sm btn-outline-secondary">Di Halaman Transaksi</a>
    </div>
    @if($riwayat->isEmpty())
        <div class="text-center text-secondary py-4 small">Belum ada produk yang ditarik</div>
    @else
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>No. Transaksi</th><th>Barang</th><th>Jumlah</th><th>Nilai Kerugian</th><th>Tanggal</th><th>Petugas</th><th>Keterangan</th></tr>
            </thead>
            <tbody>
                @foreach($riwayat as $t)
                <tr>
                    <td><a href="{{ route('transaksi.show', $t) }}" class="mono text-secondary text-decoration-none">{{ $t->no_transaksi }}</a></td>
                    <td class="fw-semibold">{{ $t->barang->nama_barang }}</td>
                    <td class="text-nowrap">{{ $t->jumlah }} {{ $t->barang->satuan }}</td>
                    <td class="text-nowrap text-danger fw-bold">Rp {{ number_format($t->total, 0, ',', '.') }}</td>
                    <td class="small text-nowrap">{{ $t->tanggal->format('d M Y') }}</td>
                    <td class="small">{{ $t->user->name ?? '-' }}</td>
                    <td class="small text-secondary" style="max-width:220px">{{ $t->keterangan }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white d-flex justify-content-end">{{ $riwayat->links() }}</div>
    @endif
</div>
@endsection
