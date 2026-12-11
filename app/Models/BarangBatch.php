<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BarangBatch extends Model
{
    protected $table = 'barang_batch';

    protected $fillable = [
        'barang_id', 'transaksi_id', 'jumlah_awal', 'sisa', 'harga_beli', 'tanggal_kadaluarsa',
    ];

    protected $casts = ['tanggal_kadaluarsa' => 'date'];

    public function barang()
    {
        return $this->belongsTo(Barang::class);
    }

    /** Batch yang masih ada isinya dan belum kadaluarsa (boleh dijual). */
    public function scopeTersedia($q)
    {
        return $q->where('sisa', '>', 0)->where(function ($w) {
            $w->whereNull('tanggal_kadaluarsa')
                ->orWhere('tanggal_kadaluarsa', '>=', today()->toDateString());
        });
    }

    /** First-Expired-First-Out: paling dekat kadaluarsa duluan, tanpa tanggal paling akhir. */
    public function scopeUrutFefo($q)
    {
        return $q->orderByRaw('tanggal_kadaluarsa is null')
            ->orderBy('tanggal_kadaluarsa')
            ->orderBy('id');
    }

    public function isKadaluarsa(): bool
    {
        return $this->tanggal_kadaluarsa !== null
            && $this->tanggal_kadaluarsa->lt(today());
    }
}
