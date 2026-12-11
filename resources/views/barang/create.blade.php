@extends('layouts.app')

@section('title', 'Tambah Barang')
@section('page-title', 'Tambah Barang')

@section('content')
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Tambah Barang Baru</h1>
        <p class="text-secondary small mb-0">Isi form di bawah untuk mendaftarkan barang baru</p>
    </div>
    <a href="{{ route('barang.index') }}" class="btn btn-light border">← Kembali</a>
</div>

<div class="card">
    <div class="card-header bg-white fw-bold py-3">Informasi Barang</div>
    <div class="card-body">
        <form method="POST" action="{{ route('barang.store') }}" class="row g-3">
            @csrf

            <div class="col-md-6">
                <label class="form-label">Kode Barang <span class="text-danger">*</span></label>
                <input type="text" value="{{ $kodeBarang }}" readonly class="form-control bg-body-secondary">
            </div>
            <div class="col-md-6">
                <label class="form-label">Nama Barang <span class="text-danger">*</span></label>
                <input type="text" name="nama_barang" class="form-control @error('nama_barang') is-invalid @enderror"
                    value="{{ old('nama_barang') }}" placeholder="Nama lengkap barang" required>
                @error('nama_barang')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-12">
                <label class="form-label">Barcode (Opsional)</label>
                <div class="input-group @error('barcode') has-validation @enderror">
                    <input type="text" name="barcode" id="barcode" class="form-control @error('barcode') is-invalid @enderror"
                        value="{{ old('barcode') }}" placeholder="Scan pakai scanner, kamera, atau ketik manual" autocomplete="off" inputmode="numeric">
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
                    <option value="" disabled {{ old('kategori', $barang->kategori ?? '') == '' ? 'selected' : '' }}>-- Pilih Kategori --</option>
                    @foreach($kategori as $kat)
                        <option value="{{ $kat }}" {{ old('kategori', $barang->kategori ?? '') == $kat ? 'selected' : '' }}>{{ $kat }}</option>
                    @endforeach
                </select>
                @error('kategori')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">Belum ada pilihannya? <a href="{{ route('master.index') }}" target="_blank">Tambah di Master Data</a></div>
            </div>
            <div class="col-md-6">
                <label class="form-label">Satuan <span class="text-danger">*</span></label>
                <select name="satuan" class="form-select @error('satuan') is-invalid @enderror" required>
                    <option value="" disabled {{ old('satuan', $barang->satuan ?? '') == '' ? 'selected' : '' }}>-- Pilih Satuan --</option>
                    @foreach($satuan as $sat)
                        <option value="{{ $sat }}" {{ old('satuan', $barang->satuan ?? '') == $sat ? 'selected' : '' }}>{{ $sat }}</option>
                    @endforeach
                </select>
                @error('satuan')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6">
                <label class="form-label">Stok Minimum <span class="text-danger">*</span></label>
                <input type="number" name="stok_minimum" class="form-control @error('stok_minimum') is-invalid @enderror"
                    value="{{ old('stok_minimum', 5) }}" min="0" required>
                @error('stok_minimum')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6 d-flex align-items-end">
                <div class="alert alert-warning py-2 px-3 small mb-0 w-100">Notifikasi muncul jika stok ≤ stok minimum</div>
            </div>

            <div class="col-md-6">
                <label class="form-label">Stok Awal <span class="text-danger">*</span></label>
                <input type="number" name="stok" class="form-control @error('stok') is-invalid @enderror"
                    value="{{ old('stok', 0) }}" min="0" required>
                @error('stok')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Tanggal Kadaluarsa Stok Awal <span class="text-danger">*</span></label>
                <input type="date" name="tanggal_kadaluarsa" class="form-control @error('tanggal_kadaluarsa') is-invalid @enderror"
                    value="{{ old('tanggal_kadaluarsa') }}" required>
                @error('tanggal_kadaluarsa')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6">
                <label class="form-label">Harga Beli (Rp) <span class="text-danger">*</span></label>
                <input type="number" name="harga_beli" class="form-control @error('harga_beli') is-invalid @enderror"
                    value="{{ old('harga_beli', 0) }}" min="0" step="100" required>
                @error('harga_beli')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Harga Jual (Rp) <span class="text-danger">*</span></label>
                <input type="number" name="harga_jual" class="form-control @error('harga_jual') is-invalid @enderror"
                    value="{{ old('harga_jual', 0) }}" min="0" step="100" required>
                @error('harga_jual')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <!-- Margin preview -->
            <div class="col-12 d-none" id="margin-preview">
                <div class="alert alert-success mb-0 py-2 small fw-semibold" id="margin-box">
                    Margin per unit: <span id="margin-val"></span> | Persentase: <span id="margin-pct"></span>
                </div>
            </div>

            <div class="col-12">
                <label class="form-label">Deskripsi (Opsional)</label>
                <textarea name="deskripsi" class="form-control" rows="3" placeholder="Keterangan tambahan tentang barang...">{{ old('deskripsi') }}</textarea>
            </div>

            <div class="col-12 d-flex gap-2 pt-2">
                <button type="submit" class="btn btn-primary">Simpan Barang</button>
                <a href="{{ route('barang.index') }}" class="btn btn-light border">Batal</a>
            </div>
        </form>
    </div>
</div>
@include('barang.scan-barcode')
@endsection

@push('scripts')
<script>
    const beli = document.querySelector('[name=harga_beli]');
    const jual = document.querySelector('[name=harga_jual]');
    const preview = document.getElementById('margin-preview');
    const box = document.getElementById('margin-box');

    function updateMargin() {
        const b = parseFloat(beli.value) || 0;
        const j = parseFloat(jual.value) || 0;
        if (b > 0 && j > 0) {
            const margin = j - b;
            document.getElementById('margin-val').textContent = 'Rp ' + margin.toLocaleString('id-ID');
            document.getElementById('margin-pct').textContent = ((margin / b) * 100).toFixed(1) + '%';
            box.className = 'alert mb-0 py-2 small fw-semibold ' + (margin >= 0 ? 'alert-success' : 'alert-danger');
            preview.classList.remove('d-none');
        } else {
            preview.classList.add('d-none');
        }
    }

    // Scanner USB mengirim Enter di akhir scan; jangan sampai form tersubmit.
    document.getElementById('barcode').addEventListener('keydown', e => {
        if (e.key === 'Enter') e.preventDefault();
    });

    beli.addEventListener('input', updateMargin);
    jual.addEventListener('input', updateMargin);
</script>
@endpush
