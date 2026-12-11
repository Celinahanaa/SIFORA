@extends('layouts.app')

@section('title', 'Transaksi')
@section('page-title', 'Transaksi')

@section('content')
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Data Transaksi</h1>
        <p class="text-secondary small mb-0">Total {{ $transaksi->total() }} transaksi tercatat</p>
    </div>
    <a href="{{ route('transaksi.create') }}" class="btn btn-primary">＋ Catat Transaksi</a>
</div>

<!-- Filter -->
<form method="GET" action="{{ route('transaksi.index') }}" class="row g-2 mb-3">

    {{-- 1. Cari --}}
    <div class="col-12 col-lg">
        <div class="input-group">
            <span class="input-group-text bg-white"><i data-lucide="search" width="15" height="15"></i></span>
            <input type="text" name="search" class="form-control" placeholder="Cari barang/no. transaksi..." value="{{ request('search') }}">
        </div>
    </div>

    {{-- 2. Periode tanggal --}}
    <div class="col-12 col-lg-auto">
        <div class="input-group flex-nowrap">
            <span class="input-group-text bg-white text-secondary px-2">Periode</span>
            <input type="date" name="tanggal_dari" class="form-control px-2" value="{{ request('tanggal_dari') }}" aria-label="Dari tanggal transaksi">
            <span class="input-group-text bg-white text-secondary px-2">s/d</span>
            <input type="date" name="tanggal_sampai" class="form-control px-2" value="{{ request('tanggal_sampai') }}" aria-label="Sampai tanggal transaksi">
        </div>
    </div>

    {{-- 3. Jenis + tombol --}}
    <div class="col-6 col-lg-auto">
        <select name="jenis" class="form-select">
            <option value="">Semua Jenis</option>
            <option value="masuk" {{ request('jenis') == 'masuk' ? 'selected' : '' }}>Masuk</option>
            <option value="keluar" {{ request('jenis') == 'keluar' ? 'selected' : '' }}>Keluar</option>
            <option value="kadaluarsa" {{ request('jenis') == 'kadaluarsa' ? 'selected' : '' }}>Keluar - Kadaluarsa</option>
        </select>
    </div>

    <div class="col-6 col-lg-auto d-flex gap-2">
        <button type="submit" class="btn btn-primary flex-fill">Filter</button>
        @if(request()->anyFilled(['search','jenis','tanggal_dari','tanggal_sampai']))
            <a href="{{ route('transaksi.index') }}" class="btn btn-light border flex-fill">Reset</a>
        @endif
    </div>
</form>

<div class="card">
    @if($transaksi->isEmpty())
        <div class="text-center text-secondary py-5">
            <i data-lucide="book-open" width="40" height="40" class="mb-2 opacity-50"></i>
            <p class="mb-0">Tidak ada transaksi ditemukan</p>
        </div>
    @else
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>No. Transaksi</th><th>Barang</th><th>Jenis</th><th>Jumlah</th>
                    <th>Harga Satuan</th><th>Total</th><th>Keterangan</th><th>Tanggal</th><th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($transaksi as $t)
                <tr>
                    <td><span class="mono text-secondary">{{ $t->no_transaksi }}</span></td>
                    <td>
                        <a href="{{ route('barang.show', $t->barang_id) }}" class="fw-semibold text-body text-decoration-none">{{ $t->barang->nama_barang }}</a>
                        <div class="text-secondary" style="font-size:.7rem">{{ $t->barang->kode_barang }}</div>
                    </td>
                    <td>
                        @if($t->alasan === 'kadaluarsa')
                            <span class="badge rounded-pill bg-dark-subtle text-dark-emphasis" title="{{ $t->keterangan }}">
                                <i data-lucide="package-x" width="11" height="11"></i> Ditarik · Kadaluarsa
                            </span>
                        @else
                            <span class="badge rounded-pill {{ $t->jenis === 'masuk' ? 'bg-success-subtle text-success-emphasis' : 'bg-danger-subtle text-danger-emphasis' }}">
                                <i data-lucide="{{ $t->jenis === 'masuk' ? 'arrow-down' : 'arrow-up' }}" width="11" height="11"></i>
                                {{ $t->jenis === 'masuk' ? 'Masuk' : 'Keluar' }}
                            </span>
                        @endif
                    </td>
                    <td class="fw-bold text-nowrap">{{ $t->jumlah }} {{ $t->barang->satuan }}</td>
                    <td class="text-nowrap">Rp {{ number_format($t->harga_satuan, 0, ',', '.') }}</td>
                    <td class="fw-bold text-nowrap {{ $t->jenis === 'masuk' ? 'text-success' : 'text-primary' }}">Rp {{ number_format($t->total, 0, ',', '.') }}</td>
                    <td class="small text-secondary" style="max-width:160px">{{ $t->keterangan ?? '-' }}</td>
                    <td class="small text-nowrap">{{ $t->tanggal->format('d M Y') }}</td>
                    <td><a href="{{ route('transaksi.show', $t) }}" class="btn btn-sm btn-outline-secondary">Detail</a></td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">
    	{{ $transaksi->links() }}
	</div>
    @endif
</div>
@endsection
