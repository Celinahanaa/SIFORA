<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Penjualan;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\StokService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::create(['name' => 'Kasir', 'email' => uniqid() . '@test.local', 'password' => 'rahasia123']);
    }

    private function barang(string $kode, string $nama, ?string $barcode, int $stok, string $exp, int $jual = 5000): Barang
    {
        $b = Barang::create([
            'kode_barang' => $kode, 'barcode' => $barcode, 'nama_barang' => $nama, 'kategori' => 'Umum',
            'satuan' => 'Pcs', 'stok' => 0, 'stok_minimum' => 1, 'harga_beli' => 3000, 'harga_jual' => $jual,
        ]);
        (new StokService())->masuk($b, $stok, $exp);
        return $b;
    }

    public function test_halaman_pos_butuh_login_dan_bisa_dibuka(): void
    {
        $this->get('/pos')->assertRedirect('/login');
        $this->actingAs($this->user())->get('/pos')->assertOk()->assertSee('Kasir');
    }

    public function test_cari_by_barcode_exact_dan_by_nama(): void
    {
        $this->barang('BRG-001', 'Aqua', '8999999000011', 10, now()->addDays(3)->toDateString());
        $this->barang('BRG-002', 'Aqua Gelas', null, 5, now()->addDays(30)->toDateString());
        $this->actingAs($this->user());

        $r = $this->getJson('/pos/cari?q=8999999000011')->assertOk()->json();
        $this->assertSame('Aqua', $r['exact']['nama_barang']);
        $this->assertSame(10, $r['exact']['stok_tersedia']);
        $this->assertSame(3, $r['exact']['sisa_hari']);

        $r = $this->getJson('/pos/cari?q=Aqua')->json();
        $this->assertNull($r['exact']);
        $this->assertCount(2, $r['results']);

        $this->assertSame([], $this->getJson('/pos/cari?q=tidakada')->json()['results']);
    }

    public function test_cari_melaporkan_stok_kadaluarsa_terpisah(): void
    {
        $b = $this->barang('BRG-001', 'Roti', '111', 4, now()->addDays(10)->toDateString());
        (new StokService())->masuk($b, 6, now()->subDays(2)->toDateString());
        $this->actingAs($this->user());

        $e = $this->getJson('/pos/cari?q=111')->json()['exact'];
        $this->assertSame(4, $e['stok_tersedia']);
        $this->assertSame(6, $e['stok_kadaluarsa']);
    }

    public function test_checkout_membuat_nota_transaksi_keluar_dan_mengurangi_stok_fefo(): void
    {
        $a = $this->barang('BRG-001', 'Aqua', '111', 10, now()->addDays(30)->toDateString(), 5000);
        (new StokService())->masuk($a, 5, now()->addDays(2)->toDateString());   // batch lebih cepat kadaluarsa
        $m = $this->barang('BRG-002', 'Mie', '222', 20, now()->addDays(90)->toDateString(), 3500);
        $user = $this->user();

        $res = $this->actingAs($user)->postJson('/pos', [
            'items' => [
                ['barang_id' => $a->id, 'jumlah' => 6],
                ['barang_id' => $m->id, 'jumlah' => 2],
                ['barang_id' => $m->id, 'jumlah' => 1],   // baris ganda digabung
            ],
            'bayar' => 50000,
        ])->assertOk();

        $p = Penjualan::firstOrFail();
        $res->assertJson(['redirect' => route('pos.nota', $p)]);
        $this->assertSame(6 * 5000 + 3 * 3500, (int) $p->total);   // 40.500
        $this->assertSame(9500, (int) $p->kembalian);
        $this->assertSame(2, Transaksi::where('penjualan_id', $p->id)->where('jenis', 'keluar')->count());

        $this->assertSame(9, $a->fresh()->stok);
        $this->assertSame(17, $m->fresh()->stok);
        // FEFO: batch 2-hari habis (5), lalu 1 dari batch 30-hari
        $this->assertSame([0, 9], $a->batch()->orderBy('tanggal_kadaluarsa')->pluck('sisa')->all());

        $this->get(route('pos.nota', $p))->assertOk()->assertSee($p->no_nota)->assertSee('Aqua');
    }

    public function test_harga_selalu_dari_database_bukan_dari_klien(): void
    {
        $a = $this->barang('BRG-001', 'Aqua', '111', 10, now()->addDays(30)->toDateString(), 5000);

        $this->actingAs($this->user())->postJson('/pos', [
            'items' => [['barang_id' => $a->id, 'jumlah' => 1, 'harga' => 1, 'harga_jual' => 1]],
            'bayar' => 5000,
        ])->assertOk();

        $this->assertSame(5000, (int) Penjualan::first()->total);
    }

    public function test_bayar_kurang_ditolak_dan_stok_tidak_berubah(): void
    {
        $a = $this->barang('BRG-001', 'Aqua', '111', 10, now()->addDays(30)->toDateString(), 5000);

        $this->actingAs($this->user())->postJson('/pos', [
            'items' => [['barang_id' => $a->id, 'jumlah' => 3]], 'bayar' => 10000,
        ])->assertStatus(422)->assertJsonFragment(['message' => 'Uang bayar kurang Rp 5.000.']);

        $this->assertSame(10, $a->fresh()->stok);
        $this->assertSame(10, (int) $a->batch()->sum('sisa'));
        $this->assertSame(0, Penjualan::count());
        $this->assertSame(0, Transaksi::count());
    }

    public function test_stok_kurang_atau_kadaluarsa_ditolak_tanpa_efek_samping(): void
    {
        $a = $this->barang('BRG-001', 'Aqua', '111', 10, now()->addDays(30)->toDateString());
        $k = $this->barang('BRG-002', 'Roti', '222', 5, now()->subDay()->toDateString());

        $this->actingAs($this->user())->postJson('/pos', [
            'items' => [['barang_id' => $a->id, 'jumlah' => 2], ['barang_id' => $k->id, 'jumlah' => 1]],
            'bayar' => 100000,
        ])->assertStatus(422)->assertJsonFragment(['message' => 'Stok Roti tidak mencukupi. Bisa dijual: 0 Pcs (5 Pcs lainnya sudah kadaluarsa).']);

        $this->assertSame(10, $a->fresh()->stok);   // rollback total, termasuk item pertama
        $this->assertSame(0, Transaksi::count());
    }

    public function test_validasi_payload(): void
    {
        $this->actingAs($this->user())
            ->postJson('/pos', ['items' => [], 'bayar' => 0])
            ->assertStatus(422)->assertJsonValidationErrors('items');
    }
}
