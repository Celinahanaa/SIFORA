<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Penjualan extends Model
{
    protected $table = 'penjualan';

    protected $fillable = [
        'no_nota', 'user_id', 'total', 'bayar', 'kembalian', 'tanggal',
    ];

    protected $casts = ['tanggal' => 'date'];

    public function transaksi()
    {
        return $this->hasMany(Transaksi::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function generateNoNota(): string
    {
        $prefix = 'POS-' . date('Ymd') . '-';
        $last = self::where('no_nota', 'like', $prefix . '%')->orderByDesc('id')->first();
        $num = $last ? (int) substr($last->no_nota, -4) + 1 : 1;
        return $prefix . str_pad($num, 4, '0', STR_PAD_LEFT);
    }
}
