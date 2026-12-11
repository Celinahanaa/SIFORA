<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogAktivitas extends Model
{
    protected $table = 'log_aktivitas';

    protected $fillable = [
        'user_id', 'barang_id', 'kode_barang', 'nama_barang',
        'aksi', 'perubahan', 'keterangan',
    ];

    protected $casts = ['perubahan' => 'array'];

    /** Nama kolom barang -> label yang tampil di halaman log. */
    public const LABEL = [
        'nama_barang'  => 'Nama Barang',
        'barcode'      => 'Barcode',
        'kategori'     => 'Kategori',
        'satuan'       => 'Satuan',
        'stok_minimum' => 'Stok Minimum',
        'harga_beli'   => 'Harga Beli',
        'harga_jual'   => 'Harga Jual',
        'deskripsi'    => 'Deskripsi',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class);
    }

    /**
     * Catat satu aktivitas pada barang.
     *
     * @param string     $aksi       tambah | ubah | hapus | tarik
     * @param array|null $perubahan  ['harga_jual' => ['lama' => 1500, 'baru' => 2000]]
     */
    public static function catat(string $aksi, Barang $barang, ?array $perubahan = null, ?string $keterangan = null): self
    {
        return self::create([
            'user_id'     => auth()->id(),
            'barang_id'   => $barang->id,
            'kode_barang' => $barang->kode_barang,
            'nama_barang' => $barang->nama_barang,
            'aksi'        => $aksi,
            'perubahan'   => $perubahan ?: null,
            'keterangan'  => $keterangan,
        ]);
    }
}
