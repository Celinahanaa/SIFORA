@extends('layouts.app')

@section('title', 'Nota ' . $penjualan->no_nota)
@section('page-title', 'Nota Penjualan')

@section('content')
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4 d-print-none">
    <div>
        <h1 class="h4 fw-bold mb-1">Penjualan Berhasil</h1>
        <p class="mono text-secondary mb-0">{{ $penjualan->no_nota }}</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-light border" onclick="window.print()">Cetak Nota</button>
        <a href="{{ route('pos.index') }}" class="btn btn-primary">＋ Penjualan Baru</a>
    </div>
</div>

<div class="card nota-card" style="">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <span class="fw-bold">SIFORA</span>
        <span class="small text-secondary">{{ $penjualan->created_at->format('d M Y, H:i') }}</span>
    </div>
    <div class="px-3 py-2 small text-secondary border-bottom">
        No. {{ $penjualan->no_nota }} · Kasir: {{ $penjualan->user->name ?? '-' }}
    </div>
    <ul class="list-group list-group-flush">
        @foreach($penjualan->transaksi as $t)
        <li class="list-group-item d-flex justify-content-between gap-3">
            <div>
                <div class="fw-semibold">{{ $t->barang->nama_barang }}</div>
                <div class="small text-secondary">{{ $t->jumlah }} {{ $t->barang->satuan }} × Rp {{ number_format($t->harga_satuan, 0, ',', '.') }}</div>
            </div>
            <div class="fw-bold">Rp {{ number_format($t->total, 0, ',', '.') }}</div>
        </li>
        @endforeach
    </ul>
    <div class="card-body">
        <div class="d-flex justify-content-between fs-5 fw-bolder mb-2"><span>TOTAL</span><span>Rp {{ number_format($penjualan->total, 0, ',', '.') }}</span></div>
        <div class="d-flex justify-content-between text-secondary"><span>Bayar</span><span>Rp {{ number_format($penjualan->bayar, 0, ',', '.') }}</span></div>
        <div class="d-flex justify-content-between text-secondary"><span>Kembalian</span><span>Rp {{ number_format($penjualan->kembalian, 0, ',', '.') }}</span></div>
    </div>
</div>
@endsection

@push('styles')
<style>
@media print {
    .sidebar, .topbar { display: none !important; }
    main { padding: 0 !important; }
    .nota-card { box-shadow: none; border: 0; max-width: 100% !important; }
}
</style>
@endpush
