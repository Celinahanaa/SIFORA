<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\BarangBatch;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $totalBarang = Barang::count();
        $totalStokRendah = Barang::whereColumn('stok', '<=', 'stok_minimum')->count();
        // Nilai stok menurut harga beli tiap batch (bukan satu harga beli barang)
        $totalNilaiStokBeli = BarangBatch::where('sisa', '>', 0)
            ->selectRaw('SUM(sisa * harga_beli) as total')->value('total') ?? 0;
        $totalNilaiStokJual = Barang::selectRaw('SUM(stok * harga_jual) as total')->value('total') ?? 0;

        $hariIni = today()->toDateString();
        $batas = today()->addDays(7)->toDateString();

        $totalAkanKadaluarsa = BarangBatch::where('sisa', '>', 0)
            ->whereBetween('tanggal_kadaluarsa', [$hariIni, $batas])
            ->distinct()->count('barang_id');

        $totalSudahKadaluarsa = BarangBatch::where('sisa', '>', 0)
            ->where('tanggal_kadaluarsa', '<', $hariIni)
            ->distinct()->count('barang_id');

        $sudahKadaluarsaList = BarangBatch::with('barang')
            ->where('sisa', '>', 0)
            ->where('tanggal_kadaluarsa', '<', $hariIni)
            ->orderBy('tanggal_kadaluarsa')
            ->limit(5)
            ->get();

        $akanKadaluarsaList = BarangBatch::with('barang')
            ->where('sisa', '>', 0)
            ->whereBetween('tanggal_kadaluarsa', [$hariIni, $batas])
            ->orderBy('tanggal_kadaluarsa')
            ->limit(5)
            ->get();

        $barangAkanKadaluarsa = $sudahKadaluarsaList->concat($akanKadaluarsaList)->values();

        $transaksiHariIni = Transaksi::whereDate('tanggal', today())->count();

        $transaksiMasukBulanIni = Transaksi::where('jenis', 'masuk')
            ->whereMonth('tanggal', now()->month)
            ->whereYear('tanggal', now()->year)
            ->sum('total');

        // tanpaTarik(): produk yang ditarik karena kadaluarsa bukan penjualan
        $transaksiKeluarBulanIni = Transaksi::tanpaTarik()->where('jenis', 'keluar')
            ->whereMonth('tanggal', now()->month)
            ->whereYear('tanggal', now()->year)
            ->sum('total');

        // Potensi margin = nilai jual seluruh stok - modal (harga beli per batch)
        $estimasiLaba = $totalNilaiStokJual - $totalNilaiStokBeli;

        $stokRendah = Barang::whereColumn('stok', '<=', 'stok_minimum')
            ->orderBy('stok')->limit(5)->get();

        $transaksiTerbaru = Transaksi::with(['barang', 'user'])
            ->orderByDesc('created_at')->limit(8)->get();

        // Chart data: transaksi per hari, untuk bulan berjalan
        $startOfMonth = now()->startOfMonth();
        $today = now();
        $totalHari = $today->day; // sejauh ini sudah tanggal berapa di bulan ini

        $raw = Transaksi::tanpaTarik()
            ->selectRaw("DATE(tanggal) as tgl, jenis, SUM(total) as total")
            ->whereMonth('tanggal', now()->month)
            ->whereYear('tanggal', now()->year)
            ->groupBy('tgl', 'jenis')
            ->get()
            ->groupBy('tgl');

        $chartData = collect(range(0, $totalHari - 1))->map(function ($i) use ($startOfMonth, $raw) {
            $date = $startOfMonth->copy()->addDays($i);
            $key = $date->format('Y-m-d');
            $rows = $raw->get($key, collect());
            return [
                'label' => $date->format('d M'),
                'masuk' => $rows->firstWhere('jenis', 'masuk')->total ?? 0,
                'keluar' => $rows->firstWhere('jenis', 'keluar')->total ?? 0,
            ];
        });

        $totalUsers = User::count();

        return view('dashboard.index', compact(
            'totalBarang', 'totalStokRendah', 'totalNilaiStokBeli', 'totalNilaiStokJual',
            'transaksiHariIni', 'transaksiMasukBulanIni', 'transaksiKeluarBulanIni',
            'estimasiLaba', 'stokRendah', 'transaksiTerbaru', 'chartData', 'totalUsers',
            'totalAkanKadaluarsa', 'totalSudahKadaluarsa', 'barangAkanKadaluarsa'
        ));
    }
}
