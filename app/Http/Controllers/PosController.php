<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Penjualan;
use App\Models\Transaksi;
use App\Services\StokService;
use App\Services\StokTidakCukupException;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PosController extends Controller
{
    public function index()
    {
        return view('pos.index');
    }

    /**
     * Cari barang untuk kasir. Cocok persis dengan barcode / kode barang = "exact"
     * (langsung masuk keranjang), selain itu dikembalikan daftar saran by nama.
     */
    public function cari(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return response()->json(['exact' => null, 'results' => []]);
        }

        $with = ['batch' => fn ($b) => $b->where('sisa', '>', 0)];

        $exact = Barang::with($with)
            ->where('barcode', $q)
            ->orWhere('kode_barang', $q)
            ->first();

        if ($exact) {
            $item = $this->format($exact);
            return response()->json(['exact' => $item, 'results' => [$item]]);
        }

        $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
        $results = Barang::with($with)
            ->where(function ($w) use ($like) {
                $w->where('nama_barang', 'like', $like)
                  ->orWhere('kode_barang', 'like', $like)
                  ->orWhere('barcode', 'like', $like);
            })
            ->orderBy('nama_barang')
            ->limit(8)
            ->get()
            ->map(fn ($b) => $this->format($b))
            ->values();

        return response()->json(['exact' => null, 'results' => $results]);
    }

    public function store(Request $request, StokService $stok): JsonResponse
    {
        $data = $request->validate([
            'items'                => 'required|array|min:1|max:100',
            'items.*.barang_id'    => 'required|integer|exists:barang,id',
            'items.*.jumlah'       => 'required|integer|min:1',
            'bayar'                => 'required|numeric|min:0',
        ]);

        // Gabungkan baris barang yang sama, urutkan by id supaya lock konsisten (hindari deadlock).
        $items = collect($data['items'])
            ->groupBy('barang_id')
            ->map(fn ($rows) => (int) $rows->sum('jumlah'))
            ->sortKeys();

        try {
            $penjualan = DB::transaction(function () use ($items, $data, $stok) {
                $penjualan = Penjualan::create([
                    'no_nota'   => Penjualan::generateNoNota(),
                    'user_id'   => auth()->id(),
                    'total'     => 0,
                    'bayar'     => $data['bayar'],
                    'kembalian' => 0,
                    'tanggal'   => today(),
                ]);

                $total = 0;
                foreach ($items as $barangId => $jumlah) {
                    // FEFO + lock; harga selalu dari database, bukan dari browser.
                    $barang = $stok->keluar((int) $barangId, $jumlah);
                    $subtotal = $jumlah * $barang->harga_jual;
                    $total += $subtotal;

                    Transaksi::create([
                        'no_transaksi' => Transaksi::generateNoTransaksi(),
                        'barang_id'    => $barang->id,
                        'user_id'      => auth()->id(),
                        'penjualan_id' => $penjualan->id,
                        'jenis'        => 'keluar',
                        'jumlah'       => $jumlah,
                        'harga_satuan' => $barang->harga_jual,
                        'total'        => $subtotal,
                        'total'        => $subtotal,
                        'modal'        => $stok->modalTerakhir, // total harga beli dari batch yang terambil (FEFO)
                        'tanggal'      => today(),
                        'keterangan'   => 'Penjualan POS ' . $penjualan->no_nota,
                    ]);
                }

                if ($data['bayar'] < $total) {
                    $kurang = number_format($total - $data['bayar'], 0, ',', '.');
                    throw new DomainException("Uang bayar kurang Rp {$kurang}.");
                }

                $penjualan->update([
                    'total'     => $total,
                    'kembalian' => $data['bayar'] - $total,
                ]);

                return $penjualan;
            });
        } catch (StokTidakCukupException | DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['redirect' => route('pos.nota', $penjualan)]);
    }

    public function nota(Penjualan $penjualan)
    {
        $penjualan->load(['transaksi.barang', 'user']);
        return view('pos.nota', compact('penjualan'));
    }

    private function format(Barang $b): array
    {
        $tersediaBatch = $b->batch->filter(
            fn ($x) => $x->tanggal_kadaluarsa === null || $x->tanggal_kadaluarsa->gte(today())
        );
        $tersedia = (int) $tersediaBatch->sum('sisa');

        $terdekat = $tersediaBatch->whereNotNull('tanggal_kadaluarsa')
            ->sortBy('tanggal_kadaluarsa')->first();

        return [
            'id'               => $b->id,
            'nama_barang'      => $b->nama_barang,
            'kode_barang'      => $b->kode_barang,
            'barcode'          => $b->barcode,
            'satuan'           => $b->satuan,
            'harga_jual'       => (float) $b->harga_jual,
            'stok_tersedia'    => $tersedia,
            'stok_kadaluarsa'  => max(0, (int) $b->stok - $tersedia),
            'kadaluarsa'       => $terdekat?->tanggal_kadaluarsa?->format('d M Y'),
            'sisa_hari'        => $terdekat ? (int) today()->diffInDays($terdekat->tanggal_kadaluarsa, false) : null,
        ];
    }
}
