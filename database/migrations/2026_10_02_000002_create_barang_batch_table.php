<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('barang_batch', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained('barang')->cascadeOnDelete();
            $table->foreignId('transaksi_id')->nullable()->constrained('transaksi')->nullOnDelete();
            $table->unsignedInteger('jumlah_awal');
            $table->unsignedInteger('sisa');
            $table->date('tanggal_kadaluarsa')->nullable();
            $table->timestamps();

            $table->index(['barang_id', 'tanggal_kadaluarsa']);
        });

        // Data lama: satu batch per barang dari stok & tanggal kadaluarsa yang ada sekarang.
        $now = now();
        DB::table('barang')->where('stok', '>', 0)->orderBy('id')->each(function ($b) use ($now) {
            DB::table('barang_batch')->insert([
                'barang_id'          => $b->id,
                'transaksi_id'       => null,
                'jumlah_awal'        => $b->stok,
                'sisa'               => $b->stok,
                'tanggal_kadaluarsa' => $b->tanggal_kadaluarsa,
                'created_at'         => $now,
                'updated_at'         => $now,
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barang_batch');
    }
};
