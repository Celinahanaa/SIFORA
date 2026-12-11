<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\User;
use App\Services\StokService;
use App\Services\StokTidakCukupException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StokBatchTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::create(['name' => 'Kasir', 'email' => uniqid() . '@test.local', 'password' => 'rahasia123']);
    }

    private function barang(array $o = []): Barang
    {
        return Barang::create($o + [
            'kode_barang' => 'BRG-001', 'nama_barang' => 'Susu', 'kategori' => 'Minuman',
            'satuan' => 'Pcs', 'stok' => 0, 'stok_minimum' => 2,
            'harga_beli' => 3000, 'harga_jual' => 5000,
        ]);
    }

    public function test_barang_masuk_baru_tidak_menimpa_kadaluarsa_batch_lama(): void
    {
        $s = new StokService();
        $b = $this->barang();
        $lama = now()->addDays(5)->toDateString();
        $baru = now()->addDays(60)->toDateString();

        $s->masuk($b, 10, $lama);
        $s->masuk($b, 20, $baru);

        $b->refresh();
        $this->assertSame(30, $b->stok);
        $this->assertSame([10, 20], $b->batch()->orderBy('id')->pluck('sisa')->all());
        $this->assertSame($lama, $b->batch()->orderBy('id')->first()->tanggal_kadaluarsa->toDateString());
        $this->assertSame($lama, $b->tanggal_kadaluarsa->toDateString()); // cache = yang terdekat
    }

    public function test_keluar_mengambil_batch_terdekat_kadaluarsa_dulu(): void
    {
        $s = new StokService();
        $b = $this->barang();
        $s->masuk($b, 10, now()->addDays(60)->toDateString()); // masuk duluan tapi kadaluarsa lama
        $s->masuk($b, 10, now()->addDays(5)->toDateString());  // masuk belakangan tapi lebih cepat kadaluarsa
        $s->masuk($b, 10, null);                                // tanpa kadaluarsa: paling akhir

        $s->keluar($b->id, 14);

        $sisa = $b->batch()->orderBy('tanggal_kadaluarsa')->orderBy('id')->get()->pluck('sisa', 'id')->all();
        $this->assertSame(0, $sisa[2]);   // batch 5 hari: habis
        $this->assertSame(6, $sisa[1]);   // batch 60 hari: terpakai 4
        $this->assertSame(10, $sisa[3]);  // tanpa tanggal: utuh
        $this->assertSame(16, $b->fresh()->stok);
    }

    public function test_stok_kadaluarsa_tidak_bisa_dijual(): void
    {
        $s = new StokService();
        $b = $this->barang();
        $s->masuk($b, 5, now()->subDay()->toDateString());   // sudah kadaluarsa
        $s->masuk($b, 3, now()->addDays(10)->toDateString());

        $this->expectException(StokTidakCukupException::class);
        $this->expectExceptionMessage('5 Pcs lainnya sudah kadaluarsa');
        $s->keluar($b->id, 4); // total stok 8, tapi yang bisa dijual hanya 3
    }

    public function test_form_barang_masuk_via_http_membuat_batch_baru(): void
    {
        $b = $this->barang();
        $this->actingAs($this->user());
        (new StokService())->masuk($b, 5, now()->addDays(3)->toDateString());

        $this->post('/transaksi', [
            'barang_id' => $b->id, 'jenis' => 'masuk', 'jumlah' => 10, 'harga_satuan' => 3000,
            'tanggal' => today()->toDateString(), 'tanggal_kadaluarsa' => now()->addDays(90)->toDateString(),
        ])->assertRedirect('/transaksi');

        $this->assertSame(2, $b->batch()->count());
        $this->assertSame(15, $b->fresh()->stok);
        $this->assertSame(now()->addDays(3)->toDateString(), $b->batch()->orderBy('id')->first()->tanggal_kadaluarsa->toDateString());
    }

    public function test_form_barang_keluar_via_http_menolak_jika_melebihi_stok_tersedia(): void
    {
        $b = $this->barang();
        $this->actingAs($this->user());
        (new StokService())->masuk($b, 3, now()->addDays(3)->toDateString());

        $this->from('/transaksi/create')->post('/transaksi', [
            'barang_id' => $b->id, 'jenis' => 'keluar', 'jumlah' => 4, 'harga_satuan' => 5000,
            'tanggal' => today()->toDateString(),
        ])->assertRedirect('/transaksi/create')->assertSessionHasErrors('jumlah');

        $this->assertSame(3, $b->fresh()->stok);
        $this->assertSame(0, \App\Models\Transaksi::count());
    }

    public function test_halaman_barang_dan_dashboard_bisa_dibuka(): void
    {
        $b = $this->barang();
        (new StokService())->masuk($b, 4, now()->addDays(3)->toDateString());
        $this->actingAs($this->user());

        $this->get('/')->assertOk()->assertSee('Susu');
        $this->get('/barang')->assertOk();
        $this->get("/barang/{$b->id}")->assertOk()->assertSee('Batch Stok');
        $this->get("/barang/{$b->id}/edit")->assertOk();
        $this->get('/barang/create')->assertOk();
        $this->get('/transaksi/create')->assertOk();
    }

    public function test_tambah_barang_dengan_barcode_dan_stok_awal_membuat_batch(): void
    {
        $this->actingAs($this->user());

        $this->post('/barang', [
            'nama_barang' => 'Teh', 'barcode' => '8991234567890', 'kategori' => 'Minuman', 'satuan' => 'Pcs',
            'stok' => 12, 'stok_minimum' => 3, 'harga_beli' => 2000, 'harga_jual' => 3000,
            'tanggal_kadaluarsa' => now()->addDays(30)->toDateString(),
        ])->assertRedirect('/barang');

        $b = Barang::where('barcode', '8991234567890')->firstOrFail();
        $this->assertSame(12, $b->stok);
        $this->assertSame(1, $b->batch()->count());

        // barcode harus unik
        $this->post('/barang', [
            'nama_barang' => 'Teh 2', 'barcode' => '8991234567890', 'kategori' => 'Minuman', 'satuan' => 'Pcs',
            'stok' => 1, 'stok_minimum' => 1, 'harga_beli' => 1, 'harga_jual' => 2,
            'tanggal_kadaluarsa' => now()->addDays(30)->toDateString(),
        ])->assertSessionHasErrors('barcode');
    }
}
