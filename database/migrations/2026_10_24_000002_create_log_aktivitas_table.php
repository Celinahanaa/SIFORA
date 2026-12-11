<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('log_aktivitas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            // nullOnDelete: log tetap ada walaupun barangnya sudah dihapus
            $table->foreignId('barang_id')->nullable()->constrained('barang')->nullOnDelete();
            // Snapshot kode & nama, supaya log barang yang sudah dihapus tetap terbaca
            $table->string('kode_barang', 50);
            $table->string('nama_barang');
            $table->string('aksi', 20); // tambah | ubah | hapus | tarik
            $table->json('perubahan')->nullable(); // {"harga_jual": {"lama": "1500", "baru": "2000"}}
            $table->string('keterangan')->nullable();
            $table->timestamps();

            $table->index(['barang_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_aktivitas');
    }
};
