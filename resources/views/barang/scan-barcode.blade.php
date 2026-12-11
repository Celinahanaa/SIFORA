@push('scripts')
<script>
(function () {
    const btn   = document.getElementById('btnScanBarcode');
    const box   = document.getElementById('readerBarcode');
    const input = document.getElementById('barcode');
    if (!btn || !box || !input) return;

    let scanner = null;
    let selesai = false;

    function muatLib() {
        return new Promise((ok, gagal) => {
            if (window.Html5Qrcode) return ok();
            const s = document.createElement('script');
            s.src = 'https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js';
            s.onload = ok;
            s.onerror = () => gagal(new Error('Library kamera gagal dimuat. Cek koneksi internet.'));
            document.head.appendChild(s);
        });
    }

    async function tutup() {
        if (scanner) {
            await scanner.stop().catch(() => {});
            try { scanner.clear(); } catch (e) {}
            scanner = null;
        }
        box.classList.add('d-none');
    }

    btn.addEventListener('click', async () => {
        if (scanner) return tutup();
        selesai = false;
        try {
            await muatLib();
            box.classList.remove('d-none');
            scanner = new Html5Qrcode('readerBarcode');
            const F = Html5QrcodeSupportedFormats;
            await scanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 260, height: 120 },
                  formatsToSupport: [F.EAN_13, F.EAN_8, F.UPC_A, F.UPC_E, F.CODE_128, F.CODE_39] },
                async code => {
                    if (selesai) return;          // cegah callback ganda sebelum kamera berhenti
                    selesai = true;
                    input.value = code;
                    await tutup();
                    input.focus();
                }
            );
        } catch (e) {
            scanner = null;
            box.classList.add('d-none');
            alert(e.message || 'Kamera tidak bisa dibuka. Pastikan izin kamera aktif dan akses lewat HTTPS.');
        }
    });
})();
</script>
@endpush