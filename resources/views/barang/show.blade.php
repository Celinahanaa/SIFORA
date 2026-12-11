@extends('layouts.app')

@section('title', $barang->nama_barang)
@section('page-title', 'Detail Barang')

@section('content')
@php
    $warna = $barang->stok == 0 ? 'danger' : ($barang->isStokRendah() ? 'warning' : 'success');
    $stokLabel = $barang->stok == 0 ? 'Habis' : ($barang->isStokRendah() ? 'Hampir Habis' : 'Tersedia');
    $infos = [
        ['Kategori', $barang->kategori],
        ['Satuan', $barang->satuan],
        ['Barcode', $barang->barcode ?: '—'],
        ['Stok Minimum', $barang->stok_minimum . ' ' . $barang->satuan],
        ['Harga Beli Terakhir', 'Rp ' . number_format($barang->harga_beli, 0, ',', '.')],
        ['Harga Jual', 'Rp ' . number_format($barang->harga_jual, 0, ',', '.')],
        ['Margin/unit', 'Rp ' . number_format($barang->harga_jual - $barang->harga_beli, 0, ',', '.')],
        ['Potensi Laba', 'Rp ' . number_format($barang->potensi_laba, 0, ',', '.')],
    ];
@endphp

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">{{ $barang->nama_barang }}</h1>
        <p class="mono text-secondary mb-0">{{ $barang->kode_barang }}</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('barang.edit', $barang) }}" class="btn btn-light border">Edit</a>
        <a href="{{ route('transaksi.create') }}?barang_id={{ $barang->id }}" class="btn btn-primary">＋ Catat Transaksi</a>
        <a href="{{ route('barang.index') }}" class="btn btn-light border">← Kembali</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <!-- Info -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header bg-white fw-bold py-3">Informasi Barang</div>
            <div class="text-center p-4 border-bottom">
                <i data-lucide="package" width="45" height="45" class="mb-2"></i>
                <div class="display-6 fw-bolder text-{{ $warna }}-emphasis">{{ $barang->stok }}</div>
                <div class="text-secondary">{{ $barang->satuan }} tersedia</div>
                <span class="badge rounded-pill mt-2 bg-{{ $warna }}-subtle text-{{ $warna }}-emphasis">{{ $stokLabel }}</span>
            </div>
            <ul class="list-group list-group-flush">
                @foreach($infos as [$label, $val])
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <span class="small text-secondary">{{ $label }}</span>
                    <span class="small fw-semibold">{{ $val }}</span>
                </li>
                @endforeach
                @if($barang->deskripsi)
                <li class="list-group-item">
                    <div class="small text-secondary mb-1">Deskripsi</div>
                    <div class="small">{{ $barang->deskripsi }}</div>
                </li>
                @endif
            </ul>
        </div>
    </div>

    <!-- Riwayat Transaksi -->
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <span class="fw-bold">Riwayat Transaksi</span>
                <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis">{{ $transaksi->total() }} transaksi</span>
            </div>
            @if($transaksi->isEmpty())
                <div class="text-center text-secondary py-5">Belum ada transaksi untuk barang ini</div>
            @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr><th>No. Transaksi</th><th>Jenis</th><th>Jumlah</th><th>Harga Satuan</th><th>Total</th><th>Tanggal</th></tr>
                    </thead>
                    <tbody>
                        @foreach($transaksi as $t)
                        <tr>
                            <td><span class="mono">{{ $t->no_transaksi }}</span></td>
                            <td>
                                <span class="badge rounded-pill {{ $t->jenis === 'masuk' ? 'bg-success-subtle text-success-emphasis' : 'bg-danger-subtle text-danger-emphasis' }}">
                                    <i data-lucide="{{ $t->jenis === 'masuk' ? 'arrow-down' : 'arrow-up' }}" width="11" height="11"></i>
                                    {{ ucfirst($t->jenis) }}
                                </span>
                            </td>
                            <td class="fw-bold">{{ $t->jumlah }} {{ $barang->satuan }}</td>
                            <td>Rp {{ number_format($t->harga_satuan, 0, ',', '.') }}</td>
                            <td>Rp {{ number_format($t->total, 0, ',', '.') }}</td>
                            <td>{{ $t->tanggal->format('d M Y') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white d-flex justify-content-end">{{ $transaksi->links() }}</div>
            @endif
        </div>
    </div>
</div>

<!-- Batch Stok (FEFO) -->
<div class="card">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-1 py-3">
        <span class="fw-bold">Batch Stok &amp; Kadaluarsa</span>
        <span class="small text-secondary">Terjual dari batch paling dekat kadaluarsa dulu</span>
    </div>
    @if($batch->isEmpty())
        <div class="text-center text-secondary py-5">Tidak ada stok.</div>
    @else
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Tanggal</th><th>Masuk</th><th>Jumlah Awal</th><th>Sisa</th><th>Kadaluarsa</th><th>Status</th></tr>
            </thead>
            <tbody>
                @foreach($batch as $bt)
                @php $sisaHari = $bt->tanggal_kadaluarsa ? (int) today()->diffInDays($bt->tanggal_kadaluarsa, false) : null; @endphp
                <tr>
                    <td>{{ $bt->created_at->format('d M Y') }}</td>
                    <td>{{ $bt->jumlah_awal }} {{ $barang->satuan }}</td>
                    <td class="fw-bold">{{ $bt->sisa }} {{ $barang->satuan }}</td>
                    <td class="text-nowrap">Rp {{ number_format($bt->harga_beli, 0, ',', '.') }}</td>
                    <td>{{ $bt->tanggal_kadaluarsa ? $bt->tanggal_kadaluarsa->format('d M Y') : '—' }}</td>
                    <td>
                        @if($sisaHari === null)
                            <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis">Tanpa kadaluarsa</span>
                        @elseif($sisaHari < 0)
                            <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis">Kadaluarsa</span>
                        @elseif($sisaHari <= 7)
                            <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis">{{ $sisaHari }} hari lagi</span>
                        @else
                            <span class="badge rounded-pill bg-success-subtle text-success-emphasis">Aman</span>
                        @endif
                    </td>

                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>

@include('barang.riwayat-perubahan')
@endsection
