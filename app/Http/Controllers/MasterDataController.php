<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Satuan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Master data kategori & satuan. Satu controller untuk dua jenis;
 * {jenis} di route dibatasi 'kategori' atau 'satuan' (lihat routes/web.php).
 */
class MasterDataController extends Controller
{
    /** @return array{0: class-string, 1: string, 2: string} [model, kolom di tabel barang, label] */
    private function jenis(string $jenis): array
    {
        return $jenis === 'kategori'
            ? [Kategori::class, 'kategori', 'Kategori']
            : [Satuan::class, 'satuan', 'Satuan'];
    }

    public function index()
    {
        return view('master.index', [
            'kategori' => Kategori::orderBy('nama')->get(),
            'satuan' => Satuan::orderBy('nama')->get(),
            // jumlah barang yang memakai tiap kategori / satuan
            'pakai' => [
                'kategori' => Barang::selectRaw('kategori, COUNT(*) as n')->groupBy('kategori')->pluck('n', 'kategori'),
                'satuan' => Barang::selectRaw('satuan, COUNT(*) as n')->groupBy('satuan')->pluck('n', 'satuan'),
            ],
        ]);
    }

    public function store(Request $request, string $jenis)
    {
        [$model, , $label] = $this->jenis($jenis);
        $tabel = (new $model)->getTable();

        $data = $request->validate([
            'nama' => "required|string|max:100|unique:{$tabel},nama",
        ]);

        $model::create(['nama' => trim($data['nama'])]);

        return back()->with('success', "{$label} berhasil ditambahkan!");
    }

    public function update(Request $request, string $jenis, int $id)
    {
        [$model, $kolom, $label] = $this->jenis($jenis);
        $item = $model::findOrFail($id);

        $data = $request->validate([
            'nama' => "required|string|max:100|unique:{$item->getTable()},nama,{$item->id}",
        ]);

        $lama = $item->nama;
        $baru = trim($data['nama']);

        // Kategori/satuan disimpan sebagai teks di tabel barang, jadi kalau diganti namanya
        // semua barang yang memakainya ikut diganti.
        DB::transaction(function () use ($item, $lama, $baru, $kolom) {
            $item->update(['nama' => $baru]);
            Barang::where($kolom, $lama)->update([$kolom => $baru]);
        });

        return back()->with('success', "{$label} berhasil diperbarui!");
    }

    public function destroy(string $jenis, int $id)
    {
        [$model, $kolom, $label] = $this->jenis($jenis);
        $item = $model::findOrFail($id);

        $dipakai = Barang::where($kolom, $item->nama)->count();
        if ($dipakai > 0) {
            return back()->with('error', "{$label} \"{$item->nama}\" dipakai {$dipakai} barang, jadi tidak bisa dihapus.");
        }

        $item->delete();

        return back()->with('success', "{$label} berhasil dihapus!");
    }
}
