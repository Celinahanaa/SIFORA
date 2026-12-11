<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('transaksi', function (Blueprint $table) {
            // normal = transaksi biasa (pembelian / penjualan), kadaluarsa = produk ditarik karena kadaluarsa.
            // Semua data lama otomatis jadi 'normal'.
            $table->string('alasan', 20)->default('normal')->after('jenis');

            // Batch mana yang ditarik (hanya terisi untuk alasan = kadaluarsa)
            $table->foreignId('barang_batch_id')->nullable()->after('penjualan_id')
                ->constrained('barang_batch')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('transaksi', function (Blueprint $table) {
            $table->dropConstrainedForeignId('barang_batch_id');
            $table->dropColumn('alasan');
        });
    }
};
