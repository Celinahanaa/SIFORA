@extends('layouts.app')

@section('title', 'Edit Barang')
@section('page-title', 'Edit Barang')

@section('content')
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Edit Barang</h1>
        <p class="text-secondary small mb-0">Memperbarui: <strong>{{ $barang->nama_barang }}</strong></p>
    </div>
    <a href="{{ route('barang.index') }}" class="btn btn-light border">← Kembali</a>
</div>

<div class="card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <span class="fw-bold">Edit Informasi Barang</span>
        <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis mono">{{ $barang->kode_barang }}</span>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('barang.update', $barang) }}" class="row g-3">
            @csrf @method('PUT')

            <div class="col-md-6">
                <label class="form-label">Kode Barang</label>
                <input type="text" value="{{ $barang->kode_barang }}" class="form-control bg-body-secondary mono" readonly disabled aria-describedby="kodeHelp">
                <div id="kodeHelp" class="form-text">Kode dibuat otomatis dan tidak bisa diubah.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label">Nama Barang <span class="text-danger">*</span></label>
                <input type="text" name="nama_barang" class="form-control @error('nama_barang') is-invalid @enderror"
                    value="{{ old('nama_barang', $barang->nama_barang) }}" required>
                @error('nama_barang')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-12">
                <label class="form-label">Barcode (Opsional)</label>
                <div class="input-group @error('barcode') has-validation @enderror">
                    <input type="text" name="barcode" id="barcode" class="form-control @error('barcode') is-invalid @enderror"
                        value="{{ old('barcode', $barang->barcode) }}"" placeholder="Scan pakai scanner, kamera, atau ketik manual" autocomplete="off" inputmode="numeric">
                    <button type="button" class="btn btn-light border" id="btnScanBarcode" title="Scan pakai kamera">
                        <i data-lucide="camera" width="15" height="15"></i> Kamera
                    </button>
                    @error('barcode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div id="readerBarcode" class="d-none mx-auto mt-3" style="max-width:420px"></div>
                <div class="form-text">Dipakai kasir untuk scan. Kosongkan jika barang tidak punya barcode (kasir bisa cari pakai nama / kode barang).</div>
            </div>

            <div class="col-md-6">
                <label class="form-label">Kategori <span class="text-danger">*</span></label>
                <select name="kategori" class="form-select @error('kategori') is-invalid @enderror" required>
                    <option value="">-- Pilih Kategori --</option>
                    @foreach($kategori as $kat)
                        <option value="{{ $kat }}" {{ old('kategori', $barang->kategori ?? '') == $kat ? 'selected' : '' }}>{{ $kat }}</option>
                    @endforeach
                </select>
                @error('kategori')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">Belum ada pilihannya? <a href="{{ route('master.index') }}" target="_blank">Tambah di Master Data</a></div>
            </div>
            <div class="col-md-6">
                <label class="form-label">Satuan <span class="text-danger">*</span></label>
                <select name="kategori" class="form-select @error('kategori') is-invalid @enderror" required>
                    <option value="">-- Pilih Kategori --</option>
                    @foreach($kategori as $kat)
                        <option value="{{ $kat }}" {{ old('kategori', $barang->kategori ?? '') == $kat ? 'selected' : '' }}>{{ $kat }}</option>
                    @endforeach
                </select>
                @error('kategori')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">Belum ada pilihannya? <a href="{{ route('master.index') }}" target="_blank">Tambah di Master Data</a></div>
            </div>

            <div class="col-md-6">
                <label class="form-label">Stok Saat Ini</label>
                <div class="form-control bg-body-secondary text-secondary">
                    {{ $barang->stok }} {{ $barang->satuan }} — <em>Stok masuk-keluar melalui menu Transaksi</em>
                </div>
            </div>
            <div class="col-md-6">
                <label class="form-label">Stok Minimum <span class="text-danger">*</span></label>
                <input type="number" name="stok_minimum" class="form-control" value="{{ old('stok_minimum', $barang->stok_minimum) }}" min="0" required>
            </div>

            <div class="col-12">
                <label class="form-label">Tanggal Kadaluarsa per Batch</label>
                <div class="border rounded-2 bg-body-secondary p-3 small text-secondary">
                    @forelse($batch as $bt)
                        <div class="d-flex justify-content-between gap-3 py-1">
                            <span>{{ $bt->sisa }} {{ $barang->satuan }}</span>
                            <span>
                                {{ $bt->tanggal_kadaluarsa ? $bt->tanggal_kadaluarsa->format('d M Y') : 'Tanpa kadaluarsa' }}
                                @if($bt->isKadaluarsa())<span class="badge rounded-pill bg-danger-subtle text-danger-emphasis">Kadaluarsa</span>@endif
                            </span>
                        </div>
                    @empty
                        Belum ada stok.
                    @endforelse
                    <div class="mt-2 fst-italic">Batch baru ditambah lewat Transaksi → Barang Masuk.</div>
                </div>
            </div>

            <div class="col-md-6">
                <label class="form-label">Harga Beli (Rp) <span class="text-danger">*</span></label>
                <input type="number" name="harga_beli" class="form-control" value="{{ old('harga_beli', $barang->harga_beli) }}" min="0" step="100" required>
                <div class="form-text">Harga acuan untuk barang masuk berikutnya. Harga beli batch yang sudah ada tidak berubah.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label">Harga Jual (Rp) <span class="text-danger">*</span></label>
                <input type="number" name="harga_jual" class="form-control" value="{{ old('harga_jual', $barang->harga_jual) }}" min="0" step="100" required>
            </div>

            <div class="col-12">
                <label class="form-label">Deskripsi (Opsional)</label>
                <textarea name="deskripsi" class="form-control" rows="3">{{ old('deskripsi', $barang->deskripsi) }}</textarea>
            </div>

            <div class="col-12 d-flex gap-2 pt-2">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <a href="{{ route('barang.show', $barang) }}" class="btn btn-light border">Batal</a>
            </div>
        </form>
    </div>
</div>
@include('barang.scan-barcode')
@endsection

@push('scripts')
<script>
    // Scanner USB mengirim Enter di akhir scan; jangan sampai form tersubmit.
    document.getElementById('barcode').addEventListener('keydown', e => {
        if (e.key === 'Enter') e.preventDefault();
    });
</script>
@endpush
