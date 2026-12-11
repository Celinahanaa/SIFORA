@extends('layouts.app')

@section('title', 'Kasir')
@section('page-title', 'Kasir (POS)')

@section('content')
<div class="mb-4">
    <h1 class="h4 fw-bold mb-1">Kasir</h1>
    <p class="text-secondary small mb-0">Scan barcode atau cari nama barang. Stok otomatis berkurang dari batch yang paling dekat kadaluarsa.</p>
</div>

<div id="pos-msg" class="alert d-none" role="alert"></div>

<div class="row g-3 align-items-start">
    <!-- Kiri: scan + keranjang -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <div class="d-flex gap-2">
                    <div class="position-relative flex-grow-1" id="scanWrap">
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i data-lucide="scan-barcode" width="16" height="16"></i></span>
                            <input type="text" id="scanInput" class="form-control" autocomplete="off" autofocus
                                   placeholder="Scan barcode / ketik nama atau kode barang, lalu Enter">
                        </div>
                        <div id="saran" class="list-group position-absolute w-100 shadow d-none" style="z-index:20; max-height:300px; overflow-y:auto"></div>
                    </div>
                    <button type="button" class="btn btn-light border" id="btnKamera">
                        <i data-lucide="camera" width="15" height="15"></i> <span class="d-none d-sm-inline">Kamera</span>
                    </button>
                </div>
                <div id="reader" class="d-none mx-auto mt-3" style="max-width:420px"></div>
            </div>

            <div id="cartEmpty" class="text-center text-secondary py-5 border-top">Keranjang kosong. Scan barang pertama.</div>
            <div id="cartList" class="list-group list-group-flush border-top"></div>
        </div>
    </div>

    <!-- Kanan: pembayaran -->
    <div class="col-lg-4">
        <div class="card position-sticky" style="top:80px">
            <div class="card-header bg-white fw-bold py-3">Pembayaran</div>
            <div class="card-body">
                <div class="d-flex justify-content-between py-1 text-secondary"><span>Jumlah item</span><strong class="text-body" id="sumItem">0</strong></div>
                <div class="d-flex justify-content-between align-items-center border-top mt-2 pt-3">
                    <span class="text-secondary">Total</span>
                    <strong class="fs-3 fw-bolder" id="sumTotal">Rp 0</strong>
                </div>

                <div class="mt-3">
                    <label class="form-label" for="bayar">Uang diterima (Rp)</label>
                    <input type="number" id="bayar" class="form-control" min="0" step="500" inputmode="numeric" placeholder="0">
                    <div class="d-flex flex-wrap gap-1 mt-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-cash="pas">Uang pas</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-cash="10000">10rb</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-cash="20000">20rb</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-cash="50000">50rb</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-cash="100000">100rb</button>
                    </div>
                </div>

                <div class="d-flex justify-content-between py-1 mt-3 text-secondary"><span>Kembalian</span><strong class="text-body" id="sumKembali">Rp 0</strong></div>

                <button type="button" class="btn btn-primary w-100 mt-3" id="btnBayar" disabled>Selesaikan Penjualan</button>
                <button type="button" class="btn btn-light border w-100 mt-2" id="btnKosong">Kosongkan Keranjang</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const URL_CARI = @json(route('pos.cari'));
const URL_BAYAR = @json(route('pos.store'));
const CSRF = document.querySelector('meta[name="csrf-token"]').content;

const cart = new Map();            // id -> {id,nama,satuan,harga,qty,max,kadaluarsa,sisa_hari}
const $ = id => document.getElementById(id);
const scanInput = $('scanInput'), saran = $('saran'), bayar = $('bayar');
const fmt = n => 'Rp ' + Math.round(n || 0).toLocaleString('id-ID');
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

// ── Notifikasi & bunyi ──
let msgTimer, audioCtx;
function notify(text, type = 'error') {
    const el = $('pos-msg');
    el.className = 'alert alert-' + (type === 'error' ? 'danger' : type);
    el.textContent = text;
    el.classList.remove('d-none');
    clearTimeout(msgTimer);
    msgTimer = setTimeout(() => el.classList.add('d-none'), 4000);
}
function beep(ok = true) {
    try {
        audioCtx = audioCtx || new (window.AudioContext || window.webkitAudioContext)();
        const o = audioCtx.createOscillator(), g = audioCtx.createGain();
        o.connect(g); g.connect(audioCtx.destination);
        o.frequency.value = ok ? 880 : 220; g.gain.value = .08;
        o.start(); o.stop(audioCtx.currentTime + (ok ? .08 : .25));
    } catch (e) {}
}

// ── Keranjang ──
function addToCart(item) {
    if (item.stok_tersedia <= 0) {
        beep(false);
        notify(item.stok_kadaluarsa > 0
            ? `${item.nama_barang}: semua stok (${item.stok_kadaluarsa} ${item.satuan}) sudah kadaluarsa, tidak bisa dijual.`
            : `${item.nama_barang}: stok habis.`);
        return;
    }
    const cur = cart.get(item.id);
    if (cur) {
        if (cur.qty >= cur.max) { beep(false); notify(`Stok ${item.nama_barang} yang bisa dijual hanya ${cur.max} ${item.satuan}.`); return; }
        cur.qty++;
    } else {
        cart.set(item.id, {
            id: item.id, nama: item.nama_barang, satuan: item.satuan, harga: item.harga_jual,
            qty: 1, max: item.stok_tersedia, kadaluarsa: item.kadaluarsa, sisa_hari: item.sisa_hari,
            stok_kadaluarsa: item.stok_kadaluarsa,
        });
    }
    beep(true);
    render();
}

function render() {
    const rows = [...cart.values()];
    $('cartEmpty').classList.toggle('d-none', rows.length > 0);
    $('cartList').innerHTML = rows.map(r => {
        let warn = '';
        if (r.sisa_hari !== null && r.sisa_hari <= 7) {
            warn += `<span class="badge rounded-pill bg-warning-subtle text-warning-emphasis me-1">Kadaluarsa ${r.sisa_hari <= 0 ? 'hari ini' : r.sisa_hari + ' hari lagi'} (${esc(r.kadaluarsa)})</span>`;
        }
        if (r.stok_kadaluarsa > 0) {
            warn += `<span class="badge rounded-pill bg-danger-subtle text-danger-emphasis">${r.stok_kadaluarsa} ${esc(r.satuan)} sudah kadaluarsa (tidak dijual)</span>`;
        }
        return `
        <div class="list-group-item">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-sm">
                    <div class="fw-semibold">${esc(r.nama)}</div>
                    <div class="small text-secondary">${fmt(r.harga)} / ${esc(r.satuan)} · maks ${r.max}</div>
                    ${warn ? `<div class="mt-1">${warn}</div>` : ''}
                </div>
                <div class="col-auto">
                    <div class="input-group input-group-sm flex-nowrap" style="width:130px">
                        <button type="button" class="btn btn-outline-secondary" data-act="dec" data-id="${r.id}">−</button>
                        <input type="number" class="form-control text-center px-1 qty-input" min="1" max="${r.max}" value="${r.qty}" data-act="set" data-id="${r.id}">
                        <button type="button" class="btn btn-outline-secondary" data-act="inc" data-id="${r.id}">+</button>
                    </div>
                </div>
                <div class="col text-end fw-bold" style="min-width:90px">${fmt(r.harga * r.qty)}</div>
                <div class="col-auto">
                    <button type="button" class="btn btn-sm btn-link text-secondary p-1" data-act="del" data-id="${r.id}" title="Hapus"><i data-lucide="trash-2" width="16" height="16"></i></button>
                </div>
            </div>
        </div>`;
    }).join('');
    if (window.lucide) lucide.createIcons();
    updateSummary();
}

function total() { return [...cart.values()].reduce((a, r) => a + r.harga * r.qty, 0); }
function updateSummary() {
    const t = total(), b = parseFloat(bayar.value) || 0;
    $('sumItem').textContent = [...cart.values()].reduce((a, r) => a + r.qty, 0);
    $('sumTotal').textContent = fmt(t);
    $('sumKembali').textContent = fmt(Math.max(0, b - t));
    $('btnBayar').disabled = cart.size === 0 || b < t;
}

$('cartList').addEventListener('click', e => {
    const btn = e.target.closest('[data-act]'); if (!btn) return;
    const r = cart.get(+btn.dataset.id); if (!r) return;
    if (btn.dataset.act === 'inc') { if (r.qty < r.max) r.qty++; else notify(`Maksimal ${r.max} ${r.satuan}.`); }
    if (btn.dataset.act === 'dec') { r.qty--; if (r.qty < 1) cart.delete(r.id); }
    if (btn.dataset.act === 'del') cart.delete(r.id);
    render(); scanInput.focus();
});
$('cartList').addEventListener('change', e => {
    if (e.target.dataset.act !== 'set') return;
    const r = cart.get(+e.target.dataset.id); if (!r) return;
    let v = parseInt(e.target.value) || 1;
    if (v > r.max) { v = r.max; notify(`Maksimal ${r.max} ${r.satuan}.`); }
    r.qty = Math.max(1, v);
    render();
});

bayar.addEventListener('input', updateSummary);
document.querySelectorAll('[data-cash]').forEach(b => b.addEventListener('click', () => {
    bayar.value = b.dataset.cash === 'pas' ? total() : b.dataset.cash;
    updateSummary();
}));
$('btnKosong').addEventListener('click', () => { cart.clear(); bayar.value = ''; render(); scanInput.focus(); });

// ── Cari / scan ──
async function cari(q) {
    const res = await fetch(URL_CARI + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } });
    if (!res.ok) throw new Error('Gagal mencari barang');
    return res.json();
}
function tutupSaran() { saran.classList.add('d-none'); saran.innerHTML = ''; }

let saranTimer;
scanInput.addEventListener('input', () => {
    clearTimeout(saranTimer);
    const q = scanInput.value.trim();
    if (q.length < 2) return tutupSaran();
    saranTimer = setTimeout(async () => {
        try {
            const { results } = await cari(q);
            if (scanInput.value.trim() !== q) return;
            if (!results.length) return tutupSaran();
            saran.innerHTML = results.map(r => `
                <button type="button" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-3" data-id="${r.id}">
                    <span>${esc(r.nama_barang)} <small class="text-secondary">${esc(r.barcode || r.kode_barang)}</small></span>
                    <span class="text-nowrap"><strong>${fmt(r.harga_jual)}</strong> <small class="text-secondary">stok ${r.stok_tersedia}</small></span>
                </button>`).join('');
            saran._data = results;
            saran.classList.remove('d-none');
        } catch (e) {}
    }, 250);
});
saran.addEventListener('click', e => {
    const b = e.target.closest('button[data-id]'); if (!b) return;
    const item = (saran._data || []).find(r => r.id == b.dataset.id);
    if (item) addToCart(item);
    scanInput.value = ''; tutupSaran(); scanInput.focus();
});
document.addEventListener('click', e => { if (!e.target.closest('#scanWrap')) tutupSaran(); });

// Enter dari scanner USB (berperilaku seperti keyboard)
scanInput.addEventListener('keydown', async e => {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    clearTimeout(saranTimer);
    const q = scanInput.value.trim(); if (!q) return;
    await prosesKode(q);
    scanInput.value = ''; tutupSaran(); scanInput.focus();
});

async function prosesKode(q) {
    try {
        const { exact, results } = await cari(q);
        if (exact) return addToCart(exact);
        if (results.length === 1) return addToCart(results[0]);
        beep(false);
        notify(results.length ? 'Ada beberapa barang cocok. Pilih dari daftar saran.' : `Barang "${q}" belum terdaftar.`);
    } catch (e) { beep(false); notify(e.message); }
}

// ── Kamera (html5-qrcode, dimuat saat dibutuhkan; butuh HTTPS) ──
let scanner = null, lastCode = '', lastAt = 0;
function muatLib() {
    return new Promise((ok, gagal) => {
        if (window.Html5Qrcode) return ok();
        const s = document.createElement('script');
        s.src = 'https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js';
        s.onload = ok; s.onerror = () => gagal(new Error('Library kamera gagal dimuat (cek koneksi).'));
        document.head.appendChild(s);
    });
}
$('btnKamera').addEventListener('click', async () => {
    const box = $('reader');
    if (scanner) { await scanner.stop().catch(() => {}); scanner = null; box.classList.add('d-none'); return; }
    try {
        await muatLib();
        box.classList.remove('d-none');
        scanner = new Html5Qrcode('reader');
        const F = Html5QrcodeSupportedFormats;
        await scanner.start(
            { facingMode: 'environment' },
            { fps: 10, qrbox: { width: 260, height: 120 }, formatsToSupport: [F.EAN_13, F.EAN_8, F.UPC_A, F.UPC_E, F.CODE_128, F.CODE_39] },
            code => {
                const now = Date.now();
                if (code === lastCode && now - lastAt < 1500) return;   // cegah scan ganda
                lastCode = code; lastAt = now;
                prosesKode(code);
            }
        );
    } catch (e) {
        box.classList.add('d-none'); scanner = null;
        notify(e.message || 'Kamera tidak bisa dibuka. Pastikan izin kamera aktif dan akses lewat HTTPS.');
    }
});

// ── Bayar ──
$('btnBayar').addEventListener('click', async () => {
    const btn = $('btnBayar'); btn.disabled = true; btn.textContent = 'Memproses...';
    try {
        const res = await fetch(URL_BAYAR, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
            body: JSON.stringify({
                items: [...cart.values()].map(r => ({ barang_id: r.id, jumlah: r.qty })),
                bayar: parseFloat(bayar.value) || 0,
            }),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
            const msg = data.message || (data.errors ? Object.values(data.errors)[0][0] : 'Gagal menyimpan penjualan.');
            beep(false); notify(msg);
            btn.textContent = 'Selesaikan Penjualan'; updateSummary();
            return;
        }
        window.location = data.redirect;
    } catch (e) {
        notify('Tidak bisa terhubung ke server. Transaksi belum tersimpan.');
        btn.textContent = 'Selesaikan Penjualan'; updateSummary();
    }
});

render();
</script>
@endpush
