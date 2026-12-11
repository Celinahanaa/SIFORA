@extends('layouts.app')

@section('title', 'Log Aktivitas')
@section('page-title', 'Log Aktivitas')

@section('content')
@php
    $badgeAksi = [
        'tambah' => ['bg-success-subtle text-success-emphasis', 'Tambah'],
        'ubah'   => ['bg-primary-subtle text-primary-emphasis', 'Ubah'],
        'hapus'  => ['bg-danger-subtle text-danger-emphasis', 'Hapus'],
        'tarik'  => ['bg-warning-subtle text-warning-emphasis', 'Tarik Kadaluarsa'],
    ];
@endphp

<div class="mb-4">
    <h1 class="h4 fw-bold mb-1">Log Aktivitas</h1>
    <p class="text-secondary small mb-0">Riwayat perubahan data barang: siapa mengubah apa dan kapan</p>
</div>

<form method="GET" action="{{ route('log.index') }}" class="row g-2 mb-3">
    {{-- 1. Cari --}}
    <div class="col-12 col-lg">
        <div class="input-group">
            <span class="input-group-text bg-white"><i data-lucide="search" width="15" height="15"></i></span>
            <input type="text" name="search" class="form-control" placeholder="Cari nama atau kode barang..." value="{{ request('search') }}">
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

    {{-- 3. Aktivitas + tombol --}}
    <div class="col-6 col-lg-auto">
        <select name="aksi" class="form-select">
            <option value="">Semua Aktivitas</option>
            @foreach($badgeAksi as $kode => [, $nama])
                <option value="{{ $kode }}" {{ request('aksi') == $kode ? 'selected' : '' }}>{{ $nama }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-6 col-lg-auto d-flex gap-2">
        <button type="submit" class="btn btn-primary flex-fill">Filter</button>
        @if(request()->anyFilled(['search', 'aksi', 'barang_id', 'tanggal_dari', 'tanggal_sampai']))
            <a href="{{ route('log.index') }}" class="btn btn-light border flex-fill">Reset</a>
        @endif
    </div>
    @if(request('barang_id'))
        <input type="hidden" name="barang_id" value="{{ request('barang_id') }}">
    @endif
</form>

<div class="card">
    @if($log->isEmpty())
        <div class="text-center text-secondary py-5">
            <i data-lucide="history" width="40" height="40" class="mb-2 opacity-50"></i>
            <p class="mb-0">Belum ada aktivitas tercatat</p>
        </div>
    @else
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Waktu</th><th>Petugas</th><th>Barang</th><th>Aktivitas</th><th>Perubahan</th></tr>
            </thead>
            <tbody>
                @foreach($log as $l)
                @php [$kelas, $teks] = $badgeAksi[$l->aksi] ?? ['bg-secondary-subtle text-secondary-emphasis', $l->aksi]; @endphp
                <tr>
                    <td class="small text-nowrap">
                        {{ $l->created_at->format('d M Y') }}
                        <div class="text-secondary" style="font-size:.7rem">{{ $l->created_at->format('H:i') }}</div>
                    </td>
                    <td class="small">{{ $l->user->name ?? '-' }}</td>
                    <td>
                        @if($l->barang_id)
                            <a href="{{ route('barang.show', $l->barang_id) }}" class="fw-semibold text-body text-decoration-none">{{ $l->nama_barang }}</a>
                        @else
                            <span class="fw-semibold">{{ $l->nama_barang }}</span>
                        @endif
                        <div class="text-secondary mono" style="font-size:.7rem">{{ $l->kode_barang }}</div>
                    </td>
                    <td><span class="badge rounded-pill {{ $kelas }}">{{ $teks }}</span></td>
                    <td>@include('log.perubahan', ['log' => $l])</td>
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
