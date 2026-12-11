<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use App\Services\StokService;
use App\Services\StokTidakCukupException;
use Illuminate\Support\Facades\DB;

class TransaksiController extends Controller
{
    public function index(Request $request)
    {
        $query = Transaksi::with(['barang', 'user']);

        // Filter "Ditarik (Kadaluarsa)" = barang keluar dengan alasan kadaluarsa
        if ($request->jenis === 'kadaluarsa') {
            $query->where('alasan', 'kadaluarsa');
        } elseif ($request->jenis) {
            $query->where('jenis', $request->jenis);
        }

        if ($request->tanggal_dari) {
            $query->whereDate('tanggal', '>=', $request->tanggal_dari);
        }

        if ($request->tanggal_sampai) {
            $query->whereDate('tanggal', '<=', $request->tanggal_sampai);
        }

        if ($request->search) {
            // Dikelompokkan supaya orWhere tidak ikut mem-bypass filter jenis & tanggal di atas
            $query->where(function ($q) use ($request) {
                $q->whereHas('barang', fn ($b) =>
                    $b->where('nama_barang', 'like', "%{$request->search}%")
                )->orWhere('no_transaksi', 'like', "%{$request->search}%");
            });
        }

        $transaksi = $query->orderByDesc('tanggal')->orderByDesc('id')->paginate(15)->withQueryString();

        return view('transaksi.index', compact('transaksi'));
    }

    public function create()
    {
        $barang = Barang::orderBy('nama_barang')->get();
        return view('transaksi.create', compact('barang'));
    }

    public function store(Request $request, StokService $stok)
    {
        $data = $request->validate([
            'barang_id' => 'required|exists:barang,id',
            'jenis' => 'required|in:masuk,keluar',
            'jumlah' => 'required|integer|min:1',
            'harga_satuan' => 'required|numeric|min:0',
            'tanggal' => 'required|date',
            'keterangan' => 'nullable|string',
            'tanggal_kadaluarsa' => 'nullable|date|after_or_equal:today',
        ]);

        try {
            DB::transaction(function () use ($data, $stok) {
                $transaksi = Transaksi::create([
                    'no_transaksi' => Transaksi::generateNoTransaksi(),
                    'barang_id' => $data['barang_id'],
                    'jenis' => $data['jenis'],
                    'jumlah' => $data['jumlah'],
                    'harga_satuan' => $data['harga_satuan'],
                    'total' => $data['jumlah'] * $data['harga_satuan'],
                    'tanggal' => $data['tanggal'],
                    'keterangan' => $data['keterangan'] ?? null,
                    'user_id' => auth()->id(),
                ]);

                if ($data['jenis'] === 'masuk') {
                    $barang = Barang::whereKey($data['barang_id'])->lockForUpdate()->firstOrFail();
                    // Setiap barang masuk = batch baru, batch lama tidak disentuh.
                    // Harga satuan di form = harga beli batch ini; harga beli barang ikut jadi harga terakhir.
                    $stok->masuk(
                        $barang,
                        $data['jumlah'],
                        $data['tanggal_kadaluarsa'] ?? null,
                        $transaksi->id,
                        (float) $data['harga_satuan']
                    );
                } else {
                    $stok->keluar($data['barang_id'], $data['jumlah']);
                    // Modal = harga beli batch yang terambil (FEFO), dipakai untuk hitung laba.
                    $transaksi->update(['modal' => $stok->modalTerakhir]);
                }
            });
        } catch (StokTidakCukupException $e) {
            return back()->withErrors(['jumlah' => $e->getMessage()])->withInput();
        }

        return redirect()->route('transaksi.index')->with('success', 'Transaksi berhasil dicatat!');
    }

    public function show(Transaksi $transaksi)
    {
        $transaksi->load(['barang', 'user']);
        return view('transaksi.show', compact('transaksi'));
    }
}
