<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\BarangBatch;
use App\Models\LogAktivitas;
use App\Models\Transaksi;
use RuntimeException;

/**
 * Semua perubahan stok lewat sini supaya barang.stok dan barang_batch selalu sinkron.
 * Panggil di dalam DB::transaction().
 */
class StokService
{
    /**
     * Modal (total harga beli) dari batch yang diambil oleh pemanggilan keluar() terakhir.
     * Baca langsung setelah keluar(), lalu simpan ke transaksi.modal.
     */
    public float $modalTerakhir = 0;

    /**
     * Barang masuk = buat batch baru. Tidak menimpa batch lama.
     *
     * @param float|null $hargaBeli harga beli satuan batch ini. Kosong = pakai harga beli barang.
     *                              Kalau diisi dan berbeda dari harga beli di data barang,
     *                              harga beli barang ikut diperbarui (harga beli terakhir) dan dicatat di log.
     */
    public function masuk(Barang $barang, int $jumlah, ?string $kadaluarsa = null, ?int $transaksiId = null, ?float $hargaBeli = null): BarangBatch
    {
        $hargaBatch = $hargaBeli ?? (float) $barang->harga_beli;

        $batch = $barang->batch()->create([
            'transaksi_id'       => $transaksiId,
            'jumlah_awal'        => $jumlah,
            'sisa'               => $jumlah,
            'harga_beli'         => $hargaBatch,
            'tanggal_kadaluarsa' => $kadaluarsa ?: null,
        ]);

        $barang->increment('stok', $jumlah);

        // Harga beli di data barang = harga beli terakhir (jadi acuan isian form barang masuk berikutnya).
        if ($hargaBeli !== null && $hargaBeli > 0 && (float) $barang->harga_beli !== $hargaBeli) {
            $lama = $barang->harga_beli;
            $barang->forceFill(['harga_beli' => $hargaBeli])->save();

            LogAktivitas::catat(
                'ubah',
                $barang,
                ['harga_beli' => ['lama' => $lama, 'baru' => $hargaBeli]],
                'Harga beli diperbarui otomatis dari barang masuk'
            );
        }

        $barang->refreshKadaluarsa();

        return $batch;
    }

    /**
     * Barang keluar = ambil dari batch paling dekat kadaluarsa (FEFO).
     * Batch yang sudah kadaluarsa tidak dipakai. Mengembalikan Barang yang sudah di-lock.
     * Modal dari batch yang diambil tersedia di $this->modalTerakhir.
     *
     * @throws StokTidakCukupException
     */
    public function keluar(int $barangId, int $jumlah): Barang
    {
        $barang = Barang::whereKey($barangId)->lockForUpdate()->firstOrFail();

        $batches = $barang->batch()->tersedia()->urutFefo()->lockForUpdate()->get();
        $tersedia = (int) $batches->sum('sisa');

        if ($jumlah > $tersedia) {
            $kadaluarsa = max(0, $barang->stok - $tersedia);
            $pesan = "Stok {$barang->nama_barang} tidak mencukupi. Bisa dijual: {$tersedia} {$barang->satuan}";
            if ($kadaluarsa > 0) {
                $pesan .= " ({$kadaluarsa} {$barang->satuan} lainnya sudah kadaluarsa)";
            }
            throw new StokTidakCukupException($pesan . '.');
        }

        $butuh = $jumlah;
        $modal = 0.0;
        foreach ($batches as $batch) {
            if ($butuh <= 0) {
                break;
            }
            $ambil = min($batch->sisa, $butuh);
            $batch->decrement('sisa', $ambil);
            // Tiap batch dihitung dengan harga belinya sendiri
            $modal += $ambil * (float) $batch->harga_beli;
            $butuh -= $ambil;
        }

        $this->modalTerakhir = $modal;

        $barang->decrement('stok', $jumlah);
        $barang->refreshKadaluarsa();

        return $barang;
    }

    /**
     * Tarik satu batch yang sudah kadaluarsa dari stok.
     *
     * - sisa batch jadi 0, stok barang berkurang
     * - dicatat sebagai transaksi KELUAR dengan alasan 'kadaluarsa' (muncul di riwayat transaksi)
     * - nilai transaksi = jumlah x harga beli BATCH itu (kerugian), bukan harga jual
     * - dicatat juga di log aktivitas
     *
     * @throws RuntimeException jika batch kosong atau belum kadaluarsa
     */
    public function tarikKadaluarsa(int $batchId, ?string $catatan = null): Transaksi
    {
        $batch = BarangBatch::whereKey($batchId)->lockForUpdate()->firstOrFail();

        if ($batch->sisa <= 0 || ! $batch->isKadaluarsa()) {
            throw new RuntimeException('Batch ini tidak bisa ditarik: sudah kosong atau belum kadaluarsa.');
        }

        $barang = Barang::whereKey($batch->barang_id)->lockForUpdate()->firstOrFail();
        $jumlah = (int) $batch->sisa;
        $hargaBeli = (float) $batch->harga_beli ?: (float) $barang->harga_beli;

        $batch->update(['sisa' => 0]);
        $barang->decrement('stok', $jumlah);
        $barang->refreshKadaluarsa();

        $keterangan = 'Ditarik karena kadaluarsa (batch exp ' . $batch->tanggal_kadaluarsa->format('d/m/Y') . ')';
        if ($catatan) {
            $keterangan .= ' - ' . $catatan;
        }

        $transaksi = Transaksi::create([
            'no_transaksi'    => Transaksi::generateNoTransaksi(),
            'barang_id'       => $barang->id,
            'user_id'         => auth()->id(),
            'jenis'           => 'keluar',
            'alasan'          => 'kadaluarsa',
            'barang_batch_id' => $batch->id,
            'jumlah'          => $jumlah,
            'harga_satuan'    => $hargaBeli,
            'total'           => $jumlah * $hargaBeli,
            'modal'           => $jumlah * $hargaBeli,
            'keterangan'      => $keterangan,
            'tanggal'         => today()->toDateString(),
        ]);

        LogAktivitas::catat('tarik', $barang, null, "Tarik {$jumlah} {$barang->satuan} kadaluarsa (batch exp {$batch->tanggal_kadaluarsa->format('d/m/Y')})");

        return $transaksi;
    }
}
