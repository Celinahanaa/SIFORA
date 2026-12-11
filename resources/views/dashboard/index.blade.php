@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
@php
    $stats = [
        ['red', 'package', 'Total Jenis Barang', $totalBarang, 'jenis produk terdaftar', route('barang.index')],
        ['yellow', 'triangle-alert', 'Stok Hampir Habis', $totalStokRendah, 'barang perlu restock', route('barang.index', ['stok' => 'rendah'])],
        ['blue', 'repeat', 'Transaksi Hari Ini', $transaksiHariIni, 'transaksi tercatat', route('transaksi.index', ['tanggal_dari' => today()->toDateString(), 'tanggal_sampai' => today()->toDateString()])],
        ['yellow', 'alarm-clock', 'Akan Kadaluarsa (7 Hari)', $totalAkanKadaluarsa, 'perlu perhatian segera', route('kadaluarsa.index')],
        ['red', 'ban', 'Sudah Kadaluarsa', $totalSudahKadaluarsa, 'segera tindak lanjuti', route('kadaluarsa.index')],
    ];
    $nilai = [
        ['green', 'trending-down',    'Nilai Stok Harga Beli', $totalNilaiStokBeli],
        ['red',   'trending-up',      'Nilai Stok Harga Jual', $totalNilaiStokJual],
        ['blue',  'circle-dollar-sign', 'Potensi Margin',      $estimasiLaba],
    ];
@endphp

<div class="row g-3 mb-3">
    @foreach($stats as [$warna, $ikon, $label, $nilaiStat, $sub, $link])
    <div class="col-6 col-lg-4 col-xl">
        <a href="{{ $link }}" class="stat-link text-decoration-none text-reset d-block h-100">
            <div class="card stat-card {{ $warna }} h-100">
                <div class="card-body">
                    <div class="stat-icon"><i data-lucide="{{ $ikon }}" width="20" height="20"></i></div>
                    <div class="stat-label mb-1">{{ $label }}</div>
                    <div class="stat-value">{{ $nilaiStat }}</div>
                    <div class="small text-secondary mt-1">{{ $sub }}</div>
                </div>
            </div>
        </a>
    </div>
    @endforeach
</div>

<div class="row g-3 mb-4">
    @foreach($nilai as [$warna, $ikon, $label, $jumlah])
    <div class="col-12 col-md-4">
        <div class="card stat-card {{ $warna }}">
            <div class="card-body">
                <div class="stat-label d-flex align-items-center gap-1"><i data-lucide="{{ $ikon }}" width="14" height="14"></i> {{ $label }}</div>
                <div class="fs-5 fw-bolder mt-2">Rp {{ number_format($jumlah, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
    @endforeach
</div>

<div class="row g-3 mb-4">
    <!-- Chart -->
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header bg-white fw-bold py-3">Transaksi Sebulan Terakhir</div>
            <div class="card-body">
                <div class="position-relative" style="min-height:280px; height:100%">
                    <canvas id="transaksiChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Stok rendah & akan kadaluarsa -->
    <div class="col-lg-4 d-flex flex-column gap-3">
        <div class="card flex-fill">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <span class="fw-bold">Stok Hampir Habis</span>
                <a href="{{ route('barang.index') }}" class="btn btn-sm btn-outline-secondary">Lihat Semua</a>
            </div>
            @if($stokRendah->isEmpty())
                <div class="text-center text-secondary py-4 small">Semua stok aman</div>
            @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <tbody>
                        @foreach($stokRendah as $b)
                        @php $urlRestock = route('transaksi.create', ['barang_id' => $b->id, 'jenis' => 'masuk']); @endphp
                        <tr role="link" onclick="window.location='{{ $urlRestock }}'" title="Klik untuk restock {{ $b->nama_barang }}">
                            <td>
                                <a href="{{ $urlRestock }}" class="fw-semibold small text-body text-decoration-none">{{ $b->nama_barang }}</a>
                                <div class="text-secondary" style="font-size:.7rem">Min: {{ $b->stok_minimum }} {{ $b->satuan }}</div>
                            </td>
                            <td class="text-end">
                                <span class="badge rounded-pill {{ $b->stok == 0 ? 'bg-danger-subtle text-danger-emphasis' : 'bg-warning-subtle text-warning-emphasis' }}">
                                    {{ $b->stok }} {{ $b->satuan }}
                                </span>
                                <i data-lucide="chevron-right" width="14" height="14" class="text-secondary"></i>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>

        <div class="card flex-fill">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <span class="fw-bold">Kadaluarsa &amp; Akan Kadaluarsa</span>
                <a href="{{ route('kadaluarsa.index') }}" class="btn btn-sm btn-outline-secondary">Kelola</a>
            </div>
            @if($barangAkanKadaluarsa->isEmpty())
                <div class="text-center text-secondary py-4 small">Tidak ada barang kadaluarsa atau mendekati kadaluarsa</div>
            @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <tbody>
                        @foreach($barangAkanKadaluarsa as $b)
                        @php $sudah = $b->tanggal_kadaluarsa->lt(today()); @endphp
                        <tr role="link" onclick="window.location='{{ route('kadaluarsa.index') }}'" class="{{ $sudah ? 'table-danger' : '' }}">
                            <td>
                                <div class="fw-semibold small {{ $sudah ? 'text-danger' : '' }}">{{ $b->barang->nama_barang }}</div>
                                <div class="text-secondary" style="font-size:.7rem">{{ $b->sisa }} {{ $b->barang->satuan }} di batch ini</div>
                            </td>
                            <td class="text-end">
                                @if($sudah)
                                    <span class="badge rounded-pill bg-danger text-white">
                                        <i data-lucide="ban" width="11" height="11"></i>
                                        Kadaluarsa {{ $b->tanggal_kadaluarsa->format('d M Y') }}
                                    </span>
                                @else
                                    <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis">{{ $b->tanggal_kadaluarsa->format('d M Y') }}</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    </div>
</div>

<!-- Transaksi Terbaru -->
<div class="card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <span class="fw-bold">Transaksi Terbaru</span>
        <a href="{{ route('transaksi.index') }}" class="btn btn-sm btn-outline-secondary">Lihat Semua</a>
    </div>
    @if($transaksiTerbaru->isEmpty())
        <div class="text-center text-secondary py-5">Belum ada transaksi tercatat</div>
    @else
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>No. Transaksi</th><th>Barang</th><th>Jenis</th><th>Jumlah</th><th>Total</th><th>Tanggal</th></tr>
            </thead>
            <tbody>
                @foreach($transaksiTerbaru as $t)
                <tr>
                    <td><span class="mono">{{ $t->no_transaksi }}</span></td>
                    <td class="fw-semibold">{{ $t->barang->nama_barang }}</td>
                    <td>
                        <span class="badge rounded-pill {{ $t->jenis === 'masuk' ? 'bg-success-subtle text-success-emphasis' : 'bg-danger-subtle text-danger-emphasis' }}">
                            <i data-lucide="{{ $t->jenis === 'masuk' ? 'arrow-down' : 'arrow-up' }}" width="11" height="11"></i>
                            {{ $t->jenis === 'masuk' ? 'Masuk' : 'Keluar' }}
                        </span>
                    </td>
                    <td>{{ $t->jumlah }} {{ $t->barang->satuan }}</td>
                    <td>Rp {{ number_format($t->total, 0, ',', '.') }}</td>
                    <td>{{ $t->tanggal->format('d M Y') }}</td>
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
const labels = @json($chartData->pluck('label'));
const masuk  = @json($chartData->pluck('masuk'));
const keluar = @json($chartData->pluck('keluar'));

new Chart(document.getElementById('transaksiChart'), {
    type: 'bar',
    data: {
        labels,
        datasets: [
            {
                label: 'Barang Masuk (Rp)',
                data: masuk,
                backgroundColor: 'rgba(39, 174, 96, 0.7)',
                borderRadius: 6,
            },
            {
                label: 'Barang Keluar (Rp)',
                data: keluar,
                backgroundColor: 'rgba(192, 57, 43, 0.7)',
                borderRadius: 6,
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'top' } },
        scales: {
            y: {
                ticks: { callback: v => 'Rp ' + (v/1000).toFixed(0) + 'k' },
                grid: { color: 'rgba(0,0,0,.05)' }
            },
            x: { grid: { display: false } }
        }
    }
});
</script>
@endpush
