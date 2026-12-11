<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Harga beli per batch: harga satuan saat batch itu dibeli.
        Schema::table('barang_batch', function (Blueprint $table) {
            $table->decimal('harga_beli', 15, 2)->default(0)->after('sisa');
        });

        // Modal (HPP) per transaksi keluar: total harga beli dari batch yang diambil.
        // Laba penjualan = total - modal.
        Schema::table('transaksi', function (Blueprint $table) {
            $table->decimal('modal', 15, 2)->default(0)->after('total');
        });

        // --- Isi data lama ---
        $hargaBarang = DB::table('barang')->pluck('harga_beli', 'id');
        $hargaMasuk = DB::table('transaksi')->where('jenis', 'masuk')->pluck('harga_satuan', 'id');

        // Batch lama: pakai harga satuan transaksi barang masuknya; kalau batch itu
        // stok awal (tanpa transaksi), pakai harga beli barang saat ini.
        DB::table('barang_batch')->orderBy('id')->each(function ($b) use ($hargaBarang, $hargaMasuk) {
            $harga = ($b->transaksi_id && isset($hargaMasuk[$b->transaksi_id]))
                ? $hargaMasuk[$b->transaksi_id]
                : ($hargaBarang[$b->barang_id] ?? 0);

            DB::table('barang_batch')->where('id', $b->id)->update(['harga_beli' => $harga]);
        });

        // Transaksi keluar lama: modal diperkirakan dari harga beli barang saat ini
        // (data lama tidak punya catatan batch yang terambil). Tarik kadaluarsa: modal = total.
        DB::table('transaksi')->where('jenis', 'keluar')->orderBy('id')->each(function ($t) use ($hargaBarang) {
            $modal = $t->alasan === 'kadaluarsa'
                ? $t->total
                : $t->jumlah * ($hargaBarang[$t->barang_id] ?? 0);

            DB::table('transaksi')->where('id', $t->id)->update(['modal' => $modal]);
        });
    }

    public function down(): void
    {
        Schema::table('transaksi', function (Blueprint $table) {
            $table->dropColumn('modal');
        });

        Schema::table('barang_batch', function (Blueprint $table) {
            $table->dropColumn('harga_beli');
        });
    }
};
