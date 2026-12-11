@extends('layouts.app')

@section('title', 'Detail Transaksi')
@section('page-title', 'Detail Transaksi')

@section('content')
@php $masuk = $transaksi->jenis === 'masuk'; @endphp

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Detail Transaksi</h1>
        <p class="mono text-secondary mb-0">{{ $transaksi->no_transaksi }}</p>
    </div>
    <a href="{{ route('transaksi.index') }}" class="btn btn-light border">← Kembali</a>
</div>

<div class="card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <span class="fw-bold">Bukti Transaksi</span>
        <span class="badge rounded-pill {{ $masuk ? 'bg-success-subtle text-success-emphasis' : 'bg-danger-subtle text-danger-emphasis' }}">
            {{ $masuk ? 'Barang Masuk' : 'Barang Keluar' }}
        </span>
    </div>
    <ul class="list-group list-group-flush">
        <li class="list-group-item d-flex justify-content-between py-3"><span class="text-secondary">No. Transaksi</span><span class="mono">{{ $transaksi->no_transaksi }}</span></li>
        <li class="list-group-item d-flex justify-content-between py-3"><span class="text-secondary">Tanggal</span><span>{{ $transaksi->tanggal->format('d F Y') }}</span></li>
        <li class="list-group-item d-flex justify-content-between py-3">
            <span class="text-secondary">Barang</span>
            <a href="{{ route('barang.show', $transaksi->barang_id) }}" class="fw-semibold">{{ $transaksi->barang->nama_barang }}</a>
        </li>
        <li class="list-group-item d-flex justify-content-between py-3"><span class="text-secondary">Kode Barang</span><span>{{ $transaksi->barang->kode_barang }}</span></li>
        <li class="list-group-item d-flex justify-content-between py-3"><span class="text-secondary">Jumlah</span><span>{{ $transaksi->jumlah }} {{ $transaksi->barang->satuan }}</span></li>
        <li class="list-group-item d-flex justify-content-between py-3"><span class="text-secondary">Harga Satuan</span><span>Rp {{ number_format($transaksi->harga_satuan, 0, ',', '.') }}</span></li>
        <li class="list-group-item d-flex justify-content-between py-3"><span class="text-secondary">Keterangan</span><span class="text-end">{{ $transaksi->keterangan ?? '-' }}</span></li>
        <li class="list-group-item d-flex justify-content-between py-3"><span class="text-secondary">Waktu Catat</span><span>{{ $transaksi->created_at->format('d M Y, H:i') }}</span></li>
        <li class="list-group-item d-flex justify-content-between align-items-center py-3 {{ $masuk ? 'bg-success-subtle' : 'bg-danger-subtle' }}">
            <span class="fw-bold">TOTAL TRANSAKSI</span>
            <span class="fs-4 fw-bolder {{ $masuk ? 'text-success-emphasis' : 'text-danger-emphasis' }}">Rp {{ number_format($transaksi->total, 0, ',', '.') }}</span>
        </li>
    </ul>
</div>
@endsection
