<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\BarangBatch;
use App\Models\Kategori;
use App\Models\LogAktivitas;
use App\Models\Satuan;
use App\Services\StokService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BarangController extends Controller
{
    public function index(Request $request)
    {
        $query = Barang::query();

        if ($request->search) {
            // Dikelompokkan supaya filter kategori tidak ikut ter-bypass oleh orWhere
            $query->where(function ($q) use ($request) {
                $q->where('nama_barang', 'like', "%{$request->search}%")
                    ->orWhere('kode_barang', 'like', "%{$request->search}%")
                    ->orWhere('barcode', 'like', "%{$request->search}%");
            });
        }

        if ($request->kategori) {
            $query->where('kategori', $request->kategori);
        }

        // Dari dashboard: ?stok=rendah -> hanya barang yang stoknya <= stok minimum
        if ($request->stok === 'rendah') {
            $query->whereColumn('stok', '<=', 'stok_minimum');
        }

        $barang = $query->orderBy('kode_barang')->paginate(10)->withQueryString();
        $kategori = Kategori::orderBy('nama')->pluck('nama');

        $akanKadaluarsa = BarangBatch::where('sisa', '>', 0)
            ->whereBetween('tanggal_kadaluarsa', [today()->toDateString(), today()->addDays(7)->toDateString()])
            ->distinct()->count('barang_id');

        return view('barang.index', compact('barang', 'kategori', 'akanKadaluarsa'));
    }

    private function generateKodeBarang(): string
    {
        $last = Barang::orderByDesc('id')->first();
        $nextNumber = $last ? ((int) substr($last->kode_barang, 4)) + 1 : 1;
        return 'BRG-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
    }

    public function create()
    {
        $kategori = Kategori::orderBy('nama')->pluck('nama');
        $satuan = Satuan::orderBy('nama')->pluck('nama');
        $kodeBarang = $this->generateKodeBarang();
        return view('barang.create', compact('kategori', 'satuan', 'kodeBarang'));
    }

    public function store(Request $request, StokService $stokService)
    {
        $data = $request->validate([
            'nama_barang' => 'required|string|max:255',
            'barcode' => 'nullable|string|max:50|unique:barang,barcode',
            // Kategori & satuan wajib dipilih dari master data
            'kategori' => ['required', Rule::exists('kategori', 'nama')],
            'satuan' => ['required', Rule::exists('satuan', 'nama')],
            'stok' => 'required|integer|min:0',
            'stok_minimum' => 'required|integer|min:0',
            'harga_beli' => 'required|numeric|min:0',
            'harga_jual' => 'required|numeric|min:0',
            'deskripsi' => 'nullable|string',
            'tanggal_kadaluarsa' => [
                Rule::requiredIf(fn () => (int) $request->stok > 0),
                'nullable', 'date', 'after_or_equal:today',
            ],
        ]);

        $data['kode_barang'] = $this->generateKodeBarang();
        $data['barcode'] = $data['barcode'] ?: null;

        $stokAwal = (int) $data['stok'];
        $kadaluarsa = $data['tanggal_kadaluarsa'] ?? null;

        // Stok awal dibuat lewat batch, bukan ditulis langsung ke barang.
        $data['stok'] = 0;
        unset($data['tanggal_kadaluarsa']);

        DB::transaction(function () use ($data, $stokAwal, $kadaluarsa, $stokService) {
            $barang = Barang::create($data);

            if ($stokAwal > 0) {
                $stokService->masuk($barang, $stokAwal, $kadaluarsa);
            }

            LogAktivitas::catat('tambah', $barang, null, 'Barang baru ditambahkan');
        });

        return redirect()->route('barang.index')->with('success', 'Barang berhasil ditambahkan!');
    }

    public function show(Barang $barang)
    {
        $transaksi = $barang->transaksi()->with('user')->orderByDesc('tanggal')->paginate(10);
        $batch = $barang->batch()->where('sisa', '>', 0)->urutFefo()->get();
        $log = LogAktivitas::with('user')->where('barang_id', $barang->id)->latest('id')->limit(10)->get();

        return view('barang.show', compact('barang', 'transaksi', 'batch', 'log'));
    }

    public function edit(Barang $barang)
    {
        $kategori = Kategori::orderBy('nama')->pluck('nama');
        $satuan = Satuan::orderBy('nama')->pluck('nama');
        $batch = $barang->batch()->where('sisa', '>', 0)->urutFefo()->get();
        return view('barang.edit', compact('barang', 'kategori', 'satuan', 'batch'));
    }

    public function update(Request $request, Barang $barang)
    {
        // kode_barang sengaja TIDAK divalidasi / tidak diambil: kode tidak boleh diubah.
        // Kalau ada yang memalsukan input kode_barang lewat inspect element, nilainya diabaikan.
        $data = $request->validate([
            'barcode' => "nullable|string|max:50|unique:barang,barcode,{$barang->id}",
            'nama_barang' => 'required|string|max:255',
            'kategori' => ['required', Rule::exists('kategori', 'nama')],
            'satuan' => ['required', Rule::exists('satuan', 'nama')],
            'stok_minimum' => 'required|integer|min:0',
            'harga_beli' => 'required|numeric|min:0',
            'harga_jual' => 'required|numeric|min:0',
            'deskripsi' => 'nullable|string',
        ]);

        // Tanggal kadaluarsa dikelola per batch (lewat Transaksi → Barang Masuk), bukan di sini.
        $data['barcode'] = $data['barcode'] ?: null;

        // Bandingkan nilai lama vs baru untuk log aktivitas (harga dibandingkan sebagai angka,
        // karena database menyimpan "900.00" sedangkan form mengirim "900").
        $angka = ['harga_beli', 'harga_jual', 'stok_minimum'];
        $lama = $barang->only(array_keys($data));
        $perubahan = [];

        foreach ($data as $field => $baru) {
            $nilaiLama = $lama[$field];
            $sama = in_array($field, $angka, true)
                ? (float) $nilaiLama === (float) $baru
                : (string) $nilaiLama === (string) ($baru ?? '');

            if (! $sama) {
                $perubahan[$field] = ['lama' => $nilaiLama, 'baru' => $baru];
            }
        }

        DB::transaction(function () use ($barang, $data, $perubahan) {
            $barang->update($data);

            if ($perubahan) {
                LogAktivitas::catat('ubah', $barang, $perubahan);
            }
        });

        return redirect()->route('barang.index')->with('success', 'Barang berhasil diperbarui!');
    }

    public function destroy(Barang $barang)
    {
        DB::transaction(function () use ($barang) {
            LogAktivitas::catat('hapus', $barang, null, 'Barang dihapus');
            $barang->delete();
        });

        return redirect()->route('barang.index')->with('success', 'Barang berhasil dihapus!');
    }
}
