<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaksi extends Model
{
    protected $table = 'transaksi';

    protected $fillable = [
        'no_transaksi', 'barang_id', 'user_id', 'penjualan_id',
        'jenis', 'alasan', 'barang_batch_id', 'jumlah', 'harga_satuan',
        'total', 'modal', 'keterangan', 'tanggal'
    ];

    protected $casts = ['tanggal' => 'date'];

    public function barang()
    {
        return $this->belongsTo(Barang::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function batch()
    {
        return $this->belongsTo(BarangBatch::class, 'barang_batch_id');
    }

    /**
     * Buang transaksi "tarik kadaluarsa" dari hitungan penjualan.
     * Pakai di semua query omzet / barang terlaris / grafik barang keluar,
     * supaya barang yang dibuang tidak dihitung sebagai barang terjual.
     */
    public function scopeTanpaTarik($q)
    {
        return $q->where('alasan', '!=', 'kadaluarsa');
    }

    public function isTarikKadaluarsa(): bool
    {
        return $this->alasan === 'kadaluarsa';
    }

    public static function generateNoTransaksi(): string
    {
        $prefix = 'TRX-' . date('Ymd') . '-';
        $last = self::where('no_transaksi', 'like', $prefix . '%')
            ->orderByDesc('id')->first();

        $num = $last ? (int) substr($last->no_transaksi, -4) + 1 : 1;
        return $prefix . str_pad($num, 4, '0', STR_PAD_LEFT);
    }
}
