@extends('layouts.app')

@section('title', 'Data Barang')
@section('page-title', 'Data Barang')
@section('page-subtitle', 'Kelola seluruh data produk koperasi')

@section('content')
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Data Barang</h1>
        <p class="text-secondary small mb-0">Total {{ $barang->total() }} barang terdaftar</p>
    </div>
    <a href="{{ route('barang.create') }}" class="btn btn-primary">＋ Tambah Barang</a>
</div>

<!-- Search & Filter -->
<form method="GET" action="{{ route('barang.index') }}" class="row g-2 mb-3">
    @if(request('stok'))<input type="hidden" name="stok" value="{{ request('stok') }}">@endif
    <div class="col-12 col-md">
        <div class="input-group">
            <span class="input-group-text bg-white"><i data-lucide="search" width="15" height="15"></i></span>
            <input type="text" name="search" class="form-control" placeholder="Cari nama, kode, atau barcode..." value="{{ request('search') }}">
        </div>
    </div>
    <div class="col-12 col-md-auto">
        <select name="kategori" class="form-select">
            <option value="">Semua Kategori</option>
            @foreach($kategori as $kat)
                <option value="{{ $kat }}" {{ request('kategori') == $kat ? 'selected' : '' }}>{{ $kat }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-12 col-md-auto d-flex gap-2">
        <button type="submit" class="btn btn-primary flex-fill">Cari</button>
        @if(request('search') || request('kategori') || request('stok'))
            <a href="{{ route('barang.index') }}" class="btn btn-light border flex-fill">Reset</a>
        @endif
    </div>
</form>

@if(request('stok') === 'rendah')
<div class="alert alert-warning py-2 d-flex justify-content-between align-items-center">
    <span>Menampilkan barang dengan <strong>stok hampir habis</strong>. Klik tombol <strong>Restock</strong> untuk menambah stoknya.</span>
    <a href="{{ route('barang.index') }}" class="btn btn-sm btn-light border">Tampilkan semua</a>
</div>
@endif

<div class="card">
    @if($barang->isEmpty())
        <div class="text-center text-secondary py-5">
            <i data-lucide="shopping-cart" width="40" height="40" class="mb-2 opacity-50"></i>
            <p class="mb-0">Tidak ada barang ditemukan</p>
        </div>
    @else
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Kode</th><th>Nama Barang</th><th>Kategori</th><th>Stok</th>
                    <th>Harga Beli</th><th>Harga Jual</th><th>Status</th><th>Kadaluarsa</th><th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($barang as $b)
                @php
                    $pct = $b->stok_minimum > 0 ? min(100, ($b->stok / ($b->stok_minimum * 3)) * 100) : 100;
                    $warnaStok = $b->stok == 0 ? 'danger' : ($b->isStokRendah() ? 'warning' : 'success');
                @endphp
                <tr>
                    <td><span class="mono text-secondary text-nowrap">{{ $b->kode_barang }}</span></td>
                    <td>
                        <div class="fw-semibold">{{ $b->nama_barang }}</div>
                        <div class="text-secondary" style="font-size:.7rem">Satuan: {{ $b->satuan }}@if($b->barcode) · Barcode: {{ $b->barcode }}@endif</div>
                    </td>
                    <td><span class="badge rounded-pill bg-info-subtle text-info-emphasis">{{ $b->kategori }}</span></td>
                    <td style="min-width:150px">
                        <div class="d-flex align-items-center gap-2">
                            <div class="progress flex-fill" style="height:5px" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar bg-{{ $warnaStok }}" style="width:{{ $pct }}%"></div>
                            </div>
                            <span class="fw-bold small text-{{ $warnaStok }}-emphasis text-nowrap">{{ $b->stok }} {{ $b->satuan }}</span>
                        </div>
                    </td>
                    <td class="text-nowrap">Rp {{ number_format($b->harga_beli, 0, ',', '.') }}</td>
                    <td class="text-nowrap">Rp {{ number_format($b->harga_jual, 0, ',', '.') }}</td>
                    <td>
                        @if($b->stok == 0)
                            <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis">Habis</span>
                        @elseif($b->isStokRendah())
                            <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis">Hampir Habis</span>
                        @else
                            <span class="badge rounded-pill bg-success-subtle text-success-emphasis">Tersedia</span>
                        @endif
                    </td>
                    <td>
                        @if($b->tanggal_kadaluarsa)
                            @php $sisaHari = (int) today()->diffInDays($b->tanggal_kadaluarsa, false); @endphp
                            @if($sisaHari < 0)
                                <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis">Kadaluarsa</span>
                            @elseif($sisaHari <= 7)
                                <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis">{{ $b->tanggal_kadaluarsa->format('d M Y') }}</span>
                            @else
                                <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis">{{ $b->tanggal_kadaluarsa->format('d M Y') }}</span>
                            @endif
                        @else
                            <span class="text-secondary">—</span>
                        @endif
                    </td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="{{ route('barang.show', $b) }}" class="btn btn-sm btn-light border" title="Detail"><i data-lucide="eye" width="10" height="10"></i></a>
                            @if($b->isStokRendah())
                                <a href="{{ route('transaksi.create', ['barang_id' => $b->id, 'jenis' => 'masuk']) }}" class="btn btn-sm btn-outline-primary" title="Restock">
                                    <i data-lucide="package-plus" width="10" height="10"></i>
                                </a>
                            @endif
                            <a href="{{ route('barang.edit', $b) }}" class="btn btn-sm btn-outline-secondary" title="Edit"><i data-lucide="pencil" width="10" height="10"></i></a>
                            <form method="POST" action="{{ route('barang.destroy', $b) }}" onsubmit="return confirm('Hapus barang {{ $b->nama_barang }}?')" class="d-flex m-0">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><i data-lucide="trash-2" width="10" height="10"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">
        {{ $barang->links() }}
    </div>
    @endif
</div>
@endsection
