<?php

namespace App\Http\Controllers;

use App\Models\BarangBatch;
use App\Models\Transaksi;
use App\Services\StokService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class KadaluarsaController extends Controller
{
    public function index()
    {
        $hariIni = today()->toDateString();

        // Batch yang sudah lewat tanggal kadaluarsa dan masih ada isinya
        $kadaluarsa = BarangBatch::with('barang')
            ->where('sisa', '>', 0)
            ->where('tanggal_kadaluarsa', '<', $hariIni)
            ->orderBy('tanggal_kadaluarsa')
            ->get();

        // Batch yang akan kadaluarsa dalam 7 hari (hanya info, belum bisa ditarik)
        $akanKadaluarsa = BarangBatch::with('barang')
            ->where('sisa', '>', 0)
            ->whereBetween('tanggal_kadaluarsa', [$hariIni, today()->addDays(7)->toDateString()])
            ->orderBy('tanggal_kadaluarsa')
            ->get();

        // Riwayat penarikan = transaksi keluar dengan alasan kadaluarsa
        $riwayat = Transaksi::with(['barang', 'user'])
            ->where('alasan', 'kadaluarsa')
            ->orderByDesc('id')
            ->paginate(10);

        return view('kadaluarsa.index', compact('kadaluarsa', 'akanKadaluarsa', 'riwayat'));
    }

    /** Tarik satu batch kadaluarsa. */
    public function tarik(Request $request, BarangBatch $batch, StokService $stok)
    {
        $data = $request->validate(['keterangan' => 'nullable|string|max:150']);

        try {
            DB::transaction(fn () => $stok->tarikKadaluarsa($batch->id, $data['keterangan'] ?? null));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Produk kadaluarsa berhasil ditarik dari stok dan dicatat di riwayat.');
    }

    /** Tarik semua batch yang sudah kadaluarsa sekaligus. */
    public function tarikSemua(StokService $stok)
    {
        $ids = BarangBatch::where('sisa', '>', 0)
            ->where('tanggal_kadaluarsa', '<', today()->toDateString())
            ->pluck('id');

        if ($ids->isEmpty()) {
            return back()->with('error', 'Tidak ada produk kadaluarsa yang perlu ditarik.');
        }

        try {
            // Semua-atau-tidak-sama-sekali: kalau satu batch gagal, tidak ada yang ditarik.
            DB::transaction(function () use ($ids, $stok) {
                foreach ($ids as $id) {
                    $stok->tarikKadaluarsa($id);
                }
            });
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "{$ids->count()} batch kadaluarsa berhasil ditarik dari stok.");
    }
}
