@extends('layouts.app')

@section('title', 'Laporan')
@section('page-title', 'Laporan')
@section('page-subtitle', 'Laporan keuangan dan inventori bulanan')

@section('content')
@php
    $namaBulan = \Carbon\Carbon::create($tahun, $bulan)->locale('id')->translatedFormat('F Y');
@endphp

<!-- Filter Bulan/Tahun -->
<form method="GET" action="{{ route('laporan.index') }}" class="row g-2 align-items-center mb-4">
    <div class="col-auto fw-semibold d-flex align-items-center gap-1">
        <i data-lucide="calendar" width="14" height="14"></i> Periode:
    </div>
    <div class="col-6 col-sm-auto">
        <select name="bulan" class="form-select" aria-label="Bulan">
            @foreach(range(1,12) as $m)
                <option value="{{ $m }}" {{ $bulan == $m ? 'selected' : '' }}>
                    {{ \Carbon\Carbon::create()->month($m)->locale('id')->monthName }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="col-6 col-sm-auto">
        <select name="tahun" class="form-select" aria-label="Tahun">
            @foreach(range(date('Y'), date('Y')-3) as $y)
                <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>{{ $y }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-12 col-sm-auto d-flex gap-2">
        <button type="submit" class="btn btn-primary flex-fill">Tampilkan</button>
        <a href="{{ route('laporan.export', ['bulan' => $bulan, 'tahun' => $tahun]) }}" class="btn btn-success flex-fill">Export Excel</a>
    </div>
</form>

<h2 class="h6 fw-bold mb-3">Laporan Periode: {{ $namaBulan }}</h2>

<!-- Summary -->
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card stat-card green">
            <div class="card-body">
                <div class="stat-icon"><i data-lucide="trending-down" width="18" height="18"></i></div>
                <div class="stat-label mb-1">Nilai Stok Harga Beli</div>
                <div class="fs-5 fw-bolder">Rp {{ number_format($totalMasuk, 0, ',', '.') }}</div>
                <div class="small text-secondary mt-1">nilai barang masuk bulan ini</div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card stat-card red">
            <div class="card-body">
                <div class="stat-icon"><i data-lucide="trending-up" width="18" height="18"></i></div>
                <div class="stat-label mb-1">Nilai Stok Harga Jual</div>
                <div class="fs-5 fw-bolder">Rp {{ number_format($totalKeluar, 0, ',', '.') }}</div>
                <div class="small text-secondary mt-1">nilai barang terjual bulan ini</div>
            </div>
        </div>
    </div>
</div>

<!-- Grafik harian -->
<div class="card mb-4">
    <div class="card-header bg-white fw-bold py-3">Grafik Transaksi</div>
    <div class="card-body">
        @if($transaksiPerHari->isEmpty())
            <div class="text-center text-secondary py-4 small">Tidak ada data transaksi bulan ini</div>
        @else
            <div class="position-relative" style="height:280px"><canvas id="harian-chart"></canvas></div>
        @endif
    </div>
</div>

<!-- Barang terlaris -->
<div class="card mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <span class="fw-bold">Barang Terlaris Bulan Ini</span>
        <span class="small text-secondary">{{ $namaBulan }}</span>
    </div>
    @if($barangTerlaris->isEmpty())
        <div class="text-center text-secondary py-5">Belum ada penjualan bulan ini</div>
    @else
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th style="width:5%">#</th><th>Nama Barang</th><th>Kategori</th><th>Total Terjual</th><th>Total Nilai</th></tr></thead>
            <tbody>
                @foreach($barangTerlaris as $i => $t)
                <tr>
                    <td>
                        @if($i < 3)
                            <i data-lucide="trophy" width="16" height="16" style="color:{{ $i == 0 ? '#F39C12' : ($i == 1 ? '#ADB5BD' : '#C0392B') }}"></i>
                        @else
                            <span class="text-secondary fw-semibold">{{ $i + 1 }}</span>
                        @endif
                    </td>
                    <td class="fw-semibold">{{ $t->barang->nama_barang }}</td>
                    <td><span class="badge rounded-pill bg-danger-subtle text-danger-emphasis">{{ $t->barang->kategori }}</span></td>
                    <td class="fw-bold">{{ $t->total_terjual }} {{ $t->barang->satuan }}</td>
                    <td>Rp {{ number_format($t->total_nilai, 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>

<!-- Barang masuk -->
<div class="card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <span class="fw-bold">Barang Masuk Bulan Ini</span>
        <span class="small text-secondary">{{ $namaBulan }}</span>
    </div>
    @if($barangMasuk->isEmpty())
        <div class="text-center text-secondary py-5">Belum ada barang masuk bulan ini</div>
    @else
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th style="width:5%">#</th><th>Nama Barang</th><th>Kategori</th><th>Total Masuk</th><th>Total Nilai</th></tr></thead>
            <tbody>
                @foreach($barangMasuk as $i => $t)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td class="fw-semibold">{{ $t->barang->nama_barang }}</td>
                    <td><span class="badge rounded-pill bg-success-subtle text-success-emphasis">{{ $t->barang->kategori }}</span></td>
                    <td class="fw-bold">{{ $t->total_masuk }} {{ $t->barang->satuan }}</td>
                    <td>Rp {{ number_format($t->total_nilai, 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
@if(!$transaksiPerHari->isEmpty())
const harianData = @json($transaksiPerHari);
const labels = Object.keys(harianData).map(d => {
    const dt = new Date(d);
    return dt.toLocaleDateString('id-ID', {day:'numeric', month:'short'});
});

const masukData  = Object.keys(harianData).map(d => {
    const rows = harianData[d];
    const m = rows.find(r => r.jenis === 'masuk');
    return m ? parseFloat(m.total) : 0;
});

const keluarData = Object.keys(harianData).map(d => {
    const rows = harianData[d];
    const k = rows.find(r => r.jenis === 'keluar');
    return k ? parseFloat(k.total) : 0;
});

new Chart(document.getElementById('harian-chart'), {
    type: 'line',
    data: {
        labels,
        datasets: [
            {
                label: 'Masuk',
                data: masukData,
                borderColor: '#27AE60',
                backgroundColor: 'rgba(39,174,96,.1)',
                tension: .3,
                fill: true,
                pointRadius: 4,
            },
            {
                label: 'Keluar',
                data: keluarData,
                borderColor: '#C0392B',
                backgroundColor: 'rgba(192,57,43,.1)',
                tension: .3,
                fill: true,
                pointRadius: 4,
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'top' } },
        scales: {
            y: {
                ticks: { callback: v => 'Rp'+(v/1000).toFixed(0)+'k' },
                grid: { color: 'rgba(0,0,0,.05)' }
            },
            x: { grid: { display: false } }
        }
    }
});
@endif
</script>
@endpush
