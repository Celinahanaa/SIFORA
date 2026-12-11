<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Nama tabel = nama kolom di tabel barang ('kategori' dan 'satuan').
        foreach (['kategori', 'satuan'] as $tabel) {
            Schema::create($tabel, function (Blueprint $table) {
                $table->id();
                $table->string('nama', 100)->unique();
                $table->timestamps();
            });

            // Isi awal dari data barang yang sudah ada, supaya dropdown langsung terisi
            // dan tidak ada barang lama yang kategori/satuannya "hilang".
            $now = now();
            DB::table('barang')
                ->whereNotNull($tabel)
                ->where($tabel, '!=', '')
                ->distinct()
                ->orderBy($tabel)
                ->pluck($tabel)
                ->each(fn ($nama) => DB::table($tabel)->insert([
                    'nama' => $nama,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kategori');
        Schema::dropIfExists('satuan');
    }
};
