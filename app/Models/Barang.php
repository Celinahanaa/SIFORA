<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Barang extends Model
{
    protected $table = 'barang';

    protected $fillable = [
        'kode_barang', 'barcode', 'nama_barang', 'kategori', 'satuan',
        'stok', 'stok_minimum', 'harga_beli', 'harga_jual',
        'deskripsi', 'tanggal_kadaluarsa',
    ];

    protected $casts = [
        'tanggal_kadaluarsa' => 'date',
    ];

    public function transaksi()
    {
        return $this->hasMany(Transaksi::class);
    }

    public function batch()
    {
        return $this->hasMany(BarangBatch::class);
    }

    /** Stok yang boleh dijual (batch belum kadaluarsa). */
    public function stokTersedia(): int
    {
        return (int) $this->batch()->tersedia()->sum('sisa');
    }

    /**
     * tanggal_kadaluarsa di tabel barang = cache tanggal terdekat dari batch yang
     * masih ada isinya. Sumber kebenaran tetap tabel barang_batch.
     */
    public function refreshKadaluarsa(): void
    {
        $terdekat = $this->batch()
            ->where('sisa', '>', 0)
            ->whereNotNull('tanggal_kadaluarsa')
            ->min('tanggal_kadaluarsa');

        $this->forceFill(['tanggal_kadaluarsa' => $terdekat])->save();
    }

    public function isStokRendah(): bool
    {
        return $this->stok <= $this->stok_minimum;
    }

    /**
     * Nilai stok saat ini menurut harga beli tiap batch (bukan satu harga beli barang).
     * barang.harga_beli hanya harga beli terakhir / acuan untuk form barang masuk.
     */
    public function nilaiStokBeli(): float
    {
        return (float) $this->batch()
            ->where('sisa', '>', 0)
            ->selectRaw('SUM(sisa * harga_beli) as total')
            ->value('total');
    }

    public function getPotensiLabaAttribute(): float
    {
        return ($this->harga_jual * $this->stok) - $this->nilaiStokBeli();
    }
}
