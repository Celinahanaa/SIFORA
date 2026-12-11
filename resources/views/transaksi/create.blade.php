@extends('layouts.app')

@section('title', 'Catat Transaksi')
@section('page-title', 'Catat Transaksi')

@section('content')
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Catat Transaksi Baru</h1>
        <p class="text-secondary small mb-0">Pilih jenis transaksi dan isi detail barang</p>
    </div>
    <a href="{{ route('transaksi.index') }}" class="btn btn-light border">← Kembali</a>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header bg-white fw-bold py-3">Form Transaksi</div>
            <div class="card-body">
                <form method="POST" action="{{ route('transaksi.store') }}" id="transaksiForm" class="row g-3">
                    @csrf

                    <!-- Jenis transaksi -->
                    <div class="col-12">
                        <label class="form-label">Jenis Transaksi <span class="text-danger">*</span></label>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="radio" class="btn-check" name="jenis" id="jenis-masuk" value="masuk" autocomplete="off" {{ old('jenis', request('jenis', 'masuk')) == 'masuk' ? 'checked' : '' }}>
                                <label class="btn btn-outline-primary w-100 flex-column py-3" for="jenis-masuk">
                                    <i data-lucide="trending-down" width="18" height="18"></i>
                                    <span class="fw-bold">Barang Masuk</span>
                                    <small class="fw-normal">Pembelian</small>
                                </label>
                            </div>
                            <div class="col-6">
                                <input type="radio" class="btn-check" name="jenis" id="jenis-keluar" value="keluar" autocomplete="off" {{ old('jenis', request('jenis')) == 'keluar' ? 'checked' : '' }}>
                                <label class="btn btn-outline-primary w-100 flex-column py-3" for="jenis-keluar">
                                    <i data-lucide="trending-up" width="18" height="18"></i>
                                    <span class="fw-bold">Barang Keluar</span>
                                    <small class="fw-normal">Penjualan</small>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Barang <span class="text-danger">*</span></label>
                        <select name="barang_id" id="barang_id" class="form-select @error('barang_id') is-invalid @enderror" required>
                            <option value="">-- Pilih Barang --</option>
                            @foreach($barang as $b)
                                <option value="{{ $b->id }}"
                                    data-stok="{{ $b->stok }}"
                                    data-satuan="{{ $b->satuan }}"
                                    data-harga-beli="{{ $b->harga_beli }}"
                                    data-harga-jual="{{ $b->harga_jual }}"
                                    {{ old('barang_id', request('barang_id')) == $b->id ? 'selected' : '' }}>
                                    {{ $b->nama_barang }} (Stok: {{ $b->stok }} {{ $b->satuan }})
                                </option>
                            @endforeach
                        </select>
                        @error('barang_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <!-- Stok info -->
                    <div class="col-12 d-none" id="stok-info">
                        <div class="alert alert-info mb-0 py-2 small">
                            Stok tersedia: <strong id="stok-val">0</strong> <span id="stok-sat"></span>
                            &nbsp;|&nbsp; Harga beli: <strong id="harga-beli-val"></strong>
                            &nbsp;|&nbsp; Harga jual: <strong id="harga-jual-val"></strong>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Jumlah <span class="text-danger">*</span></label>
                        <input type="number" name="jumlah" id="jumlah" class="form-control @error('jumlah') is-invalid @enderror"
                            value="{{ old('jumlah', 1) }}" min="1" required>
                        @error('jumlah')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Harga Satuan (Rp) <span class="text-danger">*</span></label>
                        <input type="number" name="harga_satuan" id="harga_satuan" class="form-control @error('harga_satuan') is-invalid @enderror"
                            value="{{ old('harga_satuan', 0) }}" min="0" step="100" required>
                        @error('harga_satuan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12 d-none" id="kadaluarsa-wrap">
                        <label class="form-label">Tanggal Kadaluarsa Batch Baru</label>
                        <input type="date" name="tanggal_kadaluarsa" id="tanggal_kadaluarsa" class="form-control @error('tanggal_kadaluarsa') is-invalid @enderror"
                            value="{{ old('tanggal_kadaluarsa') }}">
                        @error('tanggal_kadaluarsa')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Setiap barang masuk dicatat sebagai batch sendiri, jadi stok lama tidak terpengaruh. Kosongkan jika barang tidak punya kadaluarsa.</div>
                    </div>

                    <!-- Total -->
                    <div class="col-12">
                        <div class="d-flex justify-content-between align-items-center border rounded-2 bg-body-tertiary px-3 py-3">
                            <span class="fw-semibold text-secondary">Total Transaksi:</span>
                            <span class="fs-5 fw-bolder" id="total-val">Rp 0</span>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Tanggal Transaksi <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal" class="form-control @error('tanggal') is-invalid @enderror"
                            value="{{ old('tanggal', date('Y-m-d')) }}" required>
                        @error('tanggal')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label class="form-label">Keterangan (Opsional)</label>
                        <textarea name="keterangan" class="form-control" rows="2" placeholder="Catatan tambahan, nama supplier, dll...">{{ old('keterangan') }}</textarea>
                    </div>

                    <div class="col-12 d-flex gap-2 pt-2">
                        <button type="submit" class="btn btn-primary" id="submitBtn">Simpan Transaksi</button>
                        <a href="{{ route('transaksi.index') }}" class="btn btn-light border">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Panduan & stok rendah -->
    <div class="col-lg-5 d-flex flex-column gap-3">
        <div class="card">
            <div class="card-header bg-white fw-bold py-3 d-flex align-items-center gap-2">
                <i data-lucide="lightbulb" width="15" height="15"></i> Panduan
            </div>
            <div class="card-body small">
                <p><strong>Barang Masuk</strong> — gunakan ketika ada pembelian stok baru dari supplier. Stok akan bertambah.</p>
                <p><strong>Barang Keluar</strong> — gunakan ketika ada penjualan ke konsumen. Stok akan berkurang.</p>
                <p class="text-danger mb-0"><strong>Pastikan stok mencukupi sebelum mencatat barang keluar.</strong></p>
            </div>
        </div>

        @php $stokRendah = \App\Models\Barang::whereColumn('stok','<=','stok_minimum')->limit(5)->get(); @endphp
        @if($stokRendah->isNotEmpty())
        <div class="card">
            <div class="card-header bg-white fw-bold py-3 d-flex align-items-center gap-2">
                <i data-lucide="triangle-alert" width="15" height="15"></i> Perlu Restock
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <tbody>
                        @foreach($stokRendah as $b)
                        <tr>
                            <td class="small fw-semibold">
                                <a href="{{ route('transaksi.create', ['barang_id' => $b->id, 'jenis' => 'masuk']) }}" class="text-body text-decoration-none">{{ $b->nama_barang }}</a>
                            </td>
                            <td class="text-end">
                                <span class="badge rounded-pill {{ $b->stok == 0 ? 'bg-danger-subtle text-danger-emphasis' : 'bg-warning-subtle text-warning-emphasis' }}">
                                    {{ $b->stok }} {{ $b->satuan }}
                                </span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
const barangSelect   = document.getElementById('barang_id');
const jumlahInput    = document.getElementById('jumlah');
const hargaInput     = document.getElementById('harga_satuan');
const totalVal       = document.getElementById('total-val');
const stokInfo       = document.getElementById('stok-info');
const kadaluarsaWrap = document.getElementById('kadaluarsa-wrap');
const jenisRadios    = document.querySelectorAll('input[name=jenis]');

const jenisAktif = () => document.querySelector('input[name=jenis]:checked')?.value;
const fmtRp = n => 'Rp ' + parseInt(n || 0).toLocaleString('id-ID');

function toggleKadaluarsa() {
    kadaluarsaWrap.classList.toggle('d-none', jenisAktif() !== 'masuk');
}

if (new URLSearchParams(location.search).has('barang_id') && barangSelect.value) {
    jumlahInput.focus();
    jumlahInput.select();
}

function updateTotal() {
    totalVal.textContent = fmtRp((parseFloat(jumlahInput.value) || 0) * (parseFloat(hargaInput.value) || 0));
}

function onBarangChange() {
    const opt = barangSelect.options[barangSelect.selectedIndex];
    if (!opt.value) { stokInfo.classList.add('d-none'); return; }

    document.getElementById('stok-val').textContent = opt.dataset.stok;
    document.getElementById('stok-sat').textContent = opt.dataset.satuan;
    document.getElementById('harga-beli-val').textContent = fmtRp(opt.dataset.hargaBeli);
    document.getElementById('harga-jual-val').textContent = fmtRp(opt.dataset.hargaJual);
    stokInfo.classList.remove('d-none');

    // Isi harga otomatis sesuai jenis
    hargaInput.value = jenisAktif() === 'keluar' ? opt.dataset.hargaJual : opt.dataset.hargaBeli;
    updateTotal();
}

jenisRadios.forEach(r => r.addEventListener('change', () => {
    toggleKadaluarsa();
    const opt = barangSelect.options[barangSelect.selectedIndex];
    if (!opt.value) return;
    hargaInput.value = jenisAktif() === 'keluar' ? opt.dataset.hargaJual : opt.dataset.hargaBeli;
    updateTotal();
}));

barangSelect.addEventListener('change', onBarangChange);
jumlahInput.addEventListener('input', updateTotal);
hargaInput.addEventListener('input', updateTotal);

if (barangSelect.value) onBarangChange();
updateTotal();
toggleKadaluarsa();
</script>
@endpush
