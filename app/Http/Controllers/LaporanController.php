<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use App\Exports\LaporanExport;
use Maatwebsite\Excel\Facades\Excel;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $bulan = $request->bulan ?? now()->month;
        $tahun = $request->tahun ?? now()->year;

        $totalMasuk = Transaksi::where('jenis', 'masuk')
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->sum('total');

        $totalKeluar = Transaksi::tanpaTarik()->where('jenis', 'keluar')
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->sum('total');

        $estimasiLaba = Transaksi::tanpaTarik()->where('jenis', 'keluar')
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->with('barang')
            ->get()
            ->sum(fn($t) => ($t->harga_satuan - $t->barang->harga_beli) * $t->jumlah);

        $saldoAkhir = $totalKeluar - $totalMasuk;

        $barangTerlaris = Transaksi::tanpaTarik()->where('jenis', 'keluar')
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->selectRaw('barang_id, SUM(jumlah) as total_terjual, SUM(total) as total_nilai')
            ->groupBy('barang_id')
            ->with('barang')
            ->orderByDesc('total_terjual')
            ->limit(10)
            ->get();

        $stokRendah = Barang::whereColumn('stok', '<=', 'stok_minimum')
            ->orderBy('stok')->get();

        $barangMasuk = Transaksi::where('jenis', 'masuk')
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->selectRaw('barang_id, SUM(jumlah) as total_masuk, SUM(total) as total_nilai')
            ->groupBy('barang_id')
            ->with('barang')
            ->orderByDesc('total_masuk')
            ->limit(10)
            ->get();

        $transaksiPerHari = Transaksi::tanpaTarik()->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->selectRaw('DATE(tanggal) as tgl, jenis, SUM(total) as total')
            ->groupBy('tgl', 'jenis')
            ->orderBy('tgl')
            ->get()
            ->groupBy('tgl');

        return view('laporan.index', compact(
            'totalMasuk', 'totalKeluar', 'estimasiLaba',
            'barangTerlaris', 'barangMasuk', 'stokRendah', 'transaksiPerHari',
            'bulan', 'tahun', 'saldoAkhir'
        ));
    }

    // ✅ METHOD EXPORT
        public function export(Request $request)
    {
        $bulan = $request->bulan ?? now()->month;
        $tahun = $request->tahun ?? now()->year;

        $barangTerlaris = Transaksi::tanpaTarik()->where('jenis', 'keluar')
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->selectRaw('barang_id, SUM(jumlah) as total_terjual, SUM(total) as total_nilai')
            ->groupBy('barang_id')
            ->with('barang')
            ->orderByDesc('total_terjual')
            ->get();

        $barangMasuk = Transaksi::where('jenis', 'masuk')
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->selectRaw('barang_id, SUM(jumlah) as total_masuk, SUM(total) as total_nilai')
            ->groupBy('barang_id')
            ->with('barang')
            ->orderByDesc('total_masuk')
            ->get();

        $totalMasuk = Transaksi::where('jenis', 'masuk')
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->sum('total');

        $totalKeluar = Transaksi::tanpaTarik()->where('jenis', 'keluar')
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->sum('total');

        $dataKeluar = [];
        foreach ($barangTerlaris as $t) {
            $dataKeluar[] = [
                'Nama Barang'   => $t->barang->nama_barang,
                'Kategori'      => $t->barang->kategori,
                'Total Terjual' => $t->total_terjual . ' ' . $t->barang->satuan,
                'Total Nilai'   => $t->total_nilai,
            ];
        }

        $dataMasuk = [];
        foreach ($barangMasuk as $t) {
            $dataMasuk[] = [
                'Nama Barang'  => $t->barang->nama_barang,
                'Kategori'     => $t->barang->kategori,
                'Total Masuk'  => $t->total_masuk . ' ' . $t->barang->satuan,
                'Total Nilai'  => $t->total_nilai,
            ];
        }

        return Excel::download(
            new LaporanExport($dataKeluar, $dataMasuk, $totalMasuk, $totalKeluar, $bulan, $tahun),
            'laporan-'.$bulan.'-'.$tahun.'.xlsx'
        );
    }
}