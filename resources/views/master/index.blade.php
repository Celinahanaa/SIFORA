@extends('layouts.app')

@section('title', 'Master Data')
@section('page-title', 'Master Data')

@section('content')
<div class="mb-4">
    <h1 class="h4 fw-bold mb-1">Master Data</h1>
    <p class="text-secondary small mb-0">Kelola pilihan kategori dan satuan yang muncul di dropdown form barang</p>
</div>

@if(session('error'))
    <div class="alert alert-danger py-2">{{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

<div class="row g-3 align-items-start">
    @foreach(['kategori' => ['Kategori', $kategori], 'satuan' => ['Satuan', $satuan]] as $jenis => [$judul, $items])
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <span class="fw-bold">{{ $judul }}</span>
                <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis">{{ $items->count() }} data</span>
            </div>

            {{-- Tambah baru --}}
            <div class="card-body border-bottom">
                <form method="POST" action="{{ route('master.store', $jenis) }}" class="d-flex gap-2 m-0">
                    @csrf
                    <input type="text" name="nama" class="form-control" maxlength="100" required
                           placeholder="Tambah {{ strtolower($judul) }} baru...">
                    <button type="submit" class="btn btn-primary text-nowrap">＋ Tambah</button>
                </form>
            </div>

            {{-- Daftar --}}
            @if($items->isEmpty())
                <div class="text-center text-secondary py-4 small">Belum ada {{ strtolower($judul) }}</div>
            @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr><th>Nama</th><th class="text-center">Dipakai</th><th style="width:1%"></th></tr>
                    </thead>
                    <tbody>
                        @foreach($items as $item)
                        @php $n = $pakai[$jenis][$item->nama] ?? 0; @endphp
                        <tr>
                            <td>
                                {{-- Ubah nama: tinggal ketik lalu klik centang --}}
                                <form method="POST" action="{{ route('master.update', [$jenis, $item->id]) }}" class="d-flex gap-2 m-0">
                                    @csrf @method('PUT')
                                    <input type="text" name="nama" value="{{ $item->nama }}" maxlength="100" required
                                           class="form-control form-control-sm">
                                    <button type="submit" class="btn btn-sm btn-outline-secondary" title="Simpan nama">
                                        <i data-lucide="check" width="14" height="14"></i>
                                    </button>
                                </form>
                            </td>
                            <td class="text-center">
                                <span class="badge rounded-pill bg-info-subtle text-info-emphasis">{{ $n }} barang</span>
                            </td>
                            <td>
                                <form method="POST" action="{{ route('master.destroy', [$jenis, $item->id]) }}"
                                      onsubmit="return confirm('Hapus {{ strtolower($judul) }} {{ $item->nama }}?')" class="m-0">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger"
                                            title="{{ $n > 0 ? 'Masih dipakai barang, tidak bisa dihapus' : 'Hapus' }}"
                                            {{ $n > 0 ? 'disabled' : '' }}>
                                        <i data-lucide="trash-2" width="14" height="14"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    </div>
    @endforeach
</div>

<p class="small text-secondary mt-3 mb-0">
    Mengubah nama kategori/satuan otomatis mengubah semua barang yang memakainya. Yang masih dipakai barang tidak bisa dihapus.
</p>
@endsection
