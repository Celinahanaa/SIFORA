<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create regular user
        User::create([
            'name'     => 'User',
            'email'    => 'User123@gmail.com',
            'password' => Hash::make('User123'),
        ]);

        // Seed barang
        $barangs = [
            ['kode_barang' => 'BRG-001', 'nama_barang' => 'Rinso',                          'kategori' => 'Deterjen & Pelembut',     'satuan' => 'Sachet',  'stok' => 12,  'stok_minimum' => 3,  'harga_beli' => 900, 'harga_jual' => 1500,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-002', 'nama_barang' => 'Boom Sabun Cuci',                'kategori' => 'Deterjen & Pelembut',     'satuan' => 'Bungkus', 'stok' => 5,   'stok_minimum' => 2,  'harga_beli' => 5000,  'harga_jual' => 6000,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-003', 'nama_barang' => 'Daia Putih',                     'kategori' => 'Deterjen & Pelembut',     'satuan' => 'Sachet',  'stok' => 12,  'stok_minimum' => 3,  'harga_beli' => 900, 'harga_jual' => 1500,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-004', 'nama_barang' => 'So Klin',                        'kategori' => 'Deterjen & Pelembut',     'satuan' => 'Sachet',  'stok' => 12,  'stok_minimum' => 3,  'harga_beli' => 400,  'harga_jual' => 500,   'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-005', 'nama_barang' => 'Royale Pelembut Pakaian',        'kategori' => 'Deterjen & Pelembut',     'satuan' => 'Sachet',  'stok' => 15,  'stok_minimum' => 4,  'harga_beli' => 300,  'harga_jual' => 500,   'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-006', 'nama_barang' => 'Sunlight Sedang',                'kategori' => 'Sabun & Perawatan Diri',  'satuan' => 'Pcs',     'stok' => 5,   'stok_minimum' => 2,  'harga_beli' => 4500,  'harga_jual' => 6000,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-007', 'nama_barang' => 'Sabun Lifebuoy',                 'kategori' => 'Sabun & Perawatan Diri',  'satuan' => 'Pcs',     'stok' => 8,   'stok_minimum' => 2,  'harga_beli' => 3000,  'harga_jual' => 4500,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-008', 'nama_barang' => 'Sampo Sunsilk',                  'kategori' => 'Sabun & Perawatan Diri',  'satuan' => 'Sachet',  'stok' => 12,  'stok_minimum' => 3,  'harga_beli' => 800, 'harga_jual' => 1000,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-009', 'nama_barang' => 'Sabun Lux',                      'kategori' => 'Sabun & Perawatan Diri',  'satuan' => 'Pcs',     'stok' => 10,  'stok_minimum' => 3,  'harga_beli' => 3000,  'harga_jual' => 4500,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-010', 'nama_barang' => 'Pepsodent Besar',                'kategori' => 'Sabun & Perawatan Diri',  'satuan' => 'Pcs',     'stok' => 6,   'stok_minimum' => 2,  'harga_beli' => 9500,  'harga_jual' => 11000, 'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-011', 'nama_barang' => 'Indofood Racik Nasi Goreng',     'kategori' => 'Bumbu & Bahan Masak',     'satuan' => 'Sachet',  'stok' => 10,  'stok_minimum' => 3,  'harga_beli' => 1300, 'harga_jual' => 2000,  'tanggal_kadaluarsa' => now()->addMonths(3)],
            ['kode_barang' => 'BRG-012', 'nama_barang' => 'Indofood Racik Ayam Goreng',     'kategori' => 'Bumbu & Bahan Masak',     'satuan' => 'Sachet',  'stok' => 10,  'stok_minimum' => 3,  'harga_beli' => 1600, 'harga_jual' => 2500,  'tanggal_kadaluarsa' => now()->addMonths(3)],
            ['kode_barang' => 'BRG-013', 'nama_barang' => 'Indofood Racik Ikan Goreng',     'kategori' => 'Bumbu & Bahan Masak',     'satuan' => 'Sachet',  'stok' => 10,  'stok_minimum' => 3,  'harga_beli' => 1600, 'harga_jual' => 2500,  'tanggal_kadaluarsa' => now()->addMonths(3)],
            ['kode_barang' => 'BRG-014', 'nama_barang' => 'Sajiku Bumbu Serbaguna',         'kategori' => 'Bumbu & Bahan Masak',     'satuan' => 'Sachet',  'stok' => 10,  'stok_minimum' => 3,  'harga_beli' => 2500, 'harga_jual' => 3000,  'tanggal_kadaluarsa' => now()->addMonths(3)],
            ['kode_barang' => 'BRG-015', 'nama_barang' => 'Blue Band',                      'kategori' => 'Bumbu & Bahan Masak',     'satuan' => 'Pcs',     'stok' => 6,   'stok_minimum' => 2,  'harga_beli' => 9000,  'harga_jual' => 10000, 'tanggal_kadaluarsa' => now()->addMonths(3)],
            ['kode_barang' => 'BRG-016', 'nama_barang' => 'Segitiga Biru',                  'kategori' => 'Bumbu & Bahan Masak',     'satuan' => 'Pcs',     'stok' => 6,   'stok_minimum' => 2,  'harga_beli' => 12500, 'harga_jual' => 14000, 'tanggal_kadaluarsa' => now()->addMonths(3)],
            ['kode_barang' => 'BRG-017', 'nama_barang' => 'Minyak Goreng 500ml',            'kategori' => 'Bumbu & Bahan Masak',     'satuan' => 'Botol',   'stok' => 10,  'stok_minimum' => 3,  'harga_beli' => 12500, 'harga_jual' => 14000, 'tanggal_kadaluarsa' => now()->addMonths(3)],
            ['kode_barang' => 'BRG-018', 'nama_barang' => 'Sarden Kecil',                   'kategori' => 'Bumbu & Bahan Masak',     'satuan' => 'Kaleng',  'stok' => 6,   'stok_minimum' => 2,  'harga_beli' => 10000, 'harga_jual' => 13000, 'tanggal_kadaluarsa' => now()->addMonths(3)],
            ['kode_barang' => 'BRG-019', 'nama_barang' => 'Mie Instan (Berbagai Merk)',     'kategori' => 'Mie Instan',              'satuan' => 'Bungkus', 'stok' => 50,  'stok_minimum' => 15, 'harga_beli' => 3000,  'harga_jual' => 3500,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-020', 'nama_barang' => 'Good Day Cappuccino',            'kategori' => 'Minuman Sachet',          'satuan' => 'Sachet',  'stok' => 20,  'stok_minimum' => 6,  'harga_beli' => 2100, 'harga_jual' => 2500,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-021', 'nama_barang' => 'TOP Coffee',                     'kategori' => 'Minuman Sachet',          'satuan' => 'Sachet',  'stok' => 20,  'stok_minimum' => 6,  'harga_beli' => 1900, 'harga_jual' => 2000,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-022', 'nama_barang' => 'Kapal Api',                      'kategori' => 'Minuman Sachet',          'satuan' => 'Sachet',  'stok' => 20,  'stok_minimum' => 6,  'harga_beli' => 1600, 'harga_jual' => 2000,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-023', 'nama_barang' => 'Teh Gunung Satria',              'kategori' => 'Minuman Sachet',          'satuan' => 'Sachet',  'stok' => 10,  'stok_minimum' => 3,  'harga_beli' => 1050, 'harga_jual' => 1500,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-024', 'nama_barang' => 'TOP Gula Aren',                  'kategori' => 'Minuman Sachet',          'satuan' => 'Sachet',  'stok' => 30,  'stok_minimum' => 9,  'harga_beli' => 600, 'harga_jual' => 2000,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-025', 'nama_barang' => 'Squades Sedang',                 'kategori' => 'Minuman Botol/Dus',       'satuan' => 'Botol',   'stok' => 24,  'stok_minimum' => 7,  'harga_beli' => 2500, 'harga_jual' => 5000,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-026', 'nama_barang' => 'Ahh!',                           'kategori' => 'Makanan Ringan',          'satuan' => 'Pcs',     'stok' => 20,  'stok_minimum' => 6,  'harga_beli' => 900, 'harga_jual' => 1000,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-027', 'nama_barang' => 'Choki-Choki',                    'kategori' => 'Makanan Ringan',          'satuan' => 'Pcs',     'stok' => 20,  'stok_minimum' => 6,  'harga_beli' => 850, 'harga_jual' => 1000,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-028', 'nama_barang' => 'Chitato',                        'kategori' => 'Makanan Ringan',          'satuan' => 'Pcs',     'stok' => 15,  'stok_minimum' => 4,  'harga_beli' => 3000,  'harga_jual' => 3500,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-029', 'nama_barang' => 'Jetz',                           'kategori' => 'Makanan Ringan',          'satuan' => 'Pcs',     'stok' => 15,  'stok_minimum' => 4,  'harga_beli' => 2000,  'harga_jual' => 2500,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-030', 'nama_barang' => 'Lite',                           'kategori' => 'Makanan Ringan',          'satuan' => 'Pcs',     'stok' => 15,  'stok_minimum' => 4,  'harga_beli' => 3000,  'harga_jual' => 3500,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-031', 'nama_barang' => 'Tisu Kecil',                     'kategori' => 'Lain-lain',               'satuan' => 'Pcs',     'stok' => 8,   'stok_minimum' => 2,  'harga_beli' => 3500,  'harga_jual' => 5000,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-032', 'nama_barang' => 'Hansaplast',                     'kategori' => 'Lain-lain',               'satuan' => 'Pcs',     'stok' => 100, 'stok_minimum' => 30, 'harga_beli' => 380, 'harga_jual' => 500,   'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-033', 'nama_barang' => 'VAPE Obat Nyamuk',               'kategori' => 'Lain-lain',               'satuan' => 'Pcs',     'stok' => 5,   'stok_minimum' => 2,  'harga_beli' => 4500,  'harga_jual' => 5000,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-034', 'nama_barang' => 'Extra Joss Active',              'kategori' => 'Minuman Sachet',          'satuan' => 'Sachet',  'stok' => 12,  'stok_minimum' => 3,  'harga_beli' => 1200, 'harga_jual' => 2000,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-035', 'nama_barang' => 'Pop Mie',                        'kategori' => 'Mie Instan',              'satuan' => 'Cup',     'stok' => 5,   'stok_minimum' => 2,  'harga_beli' => 4800,  'harga_jual' => 6000,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-036', 'nama_barang' => 'Soto Ayam (Cup)',                'kategori' => 'Mie Instan',              'satuan' => 'Cup',     'stok' => 5,   'stok_minimum' => 2,  'harga_beli' => 4500,  'harga_jual' => 6000,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-037', 'nama_barang' => 'Laurier Isi 10',                 'kategori' => 'Sabun & Perawatan Diri',  'satuan' => 'Pcs',     'stok' => 6,   'stok_minimum' => 2,  'harga_beli' => 9000,  'harga_jual' => 10000, 'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-038', 'nama_barang' => 'Teh Kotak (UJ)',                 'kategori' => 'Minuman Dingin (Kulkas)',  'satuan' => 'Kotak',   'stok' => 24,  'stok_minimum' => 7,  'harga_beli' => 3500, 'harga_jual' => 5000,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-039', 'nama_barang' => 'Good Day Botol (Tiramisu)',      'kategori' => 'Minuman Dingin (Kulkas)',  'satuan' => 'Botol',   'stok' => 10,  'stok_minimum' => 3,  'harga_beli' => 5800,  'harga_jual' => 8000,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-040', 'nama_barang' => 'Sprite Kecil',                   'kategori' => 'Minuman Dingin (Kulkas)',  'satuan' => 'Botol',   'stok' => 8,   'stok_minimum' => 2,  'harga_beli' => 3500,  'harga_jual' => 5000,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-041', 'nama_barang' => 'Coca-Cola Kecil',                'kategori' => 'Minuman Dingin (Kulkas)',  'satuan' => 'Botol',   'stok' => 8,   'stok_minimum' => 2,  'harga_beli' => 3500,  'harga_jual' => 5000,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-042', 'nama_barang' => 'Pocari Sweat Kecil',             'kategori' => 'Minuman Dingin (Kulkas)',  'satuan' => 'Botol',   'stok' => 8,   'stok_minimum' => 2,  'harga_beli' => 6000,  'harga_jual' => 8000,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-043', 'nama_barang' => 'Cincau Cap Panda Sarang Burung', 'kategori' => 'Minuman Dingin (Kulkas)',  'satuan' => 'Kaleng',  'stok' => 7,   'stok_minimum' => 2,  'harga_beli' => 5800,  'harga_jual' => 8000,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-044', 'nama_barang' => 'Floridina Coco',                 'kategori' => 'Minuman Dingin (Kulkas)',  'satuan' => 'Botol',   'stok' => 8,   'stok_minimum' => 2,  'harga_beli' => 3200,  'harga_jual' => 5000,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-045', 'nama_barang' => 'Aqua',                           'kategori' => 'Minuman Dingin (Kulkas)',  'satuan' => 'Botol',   'stok' => 24,  'stok_minimum' => 7,  'harga_beli' => 2600, 'harga_jual' => 5000,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-046', 'nama_barang' => 'Yakult',                         'kategori' => 'Minuman Dingin (Kulkas)',  'satuan' => 'Botol',   'stok' => 10,  'stok_minimum' => 3,  'harga_beli' => 2100, 'harga_jual' => 2500,  'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-047', 'nama_barang' => 'Surya 16',                       'kategori' => 'Rokok',                   'satuan' => 'Bungkus', 'stok' => 12,  'stok_minimum' => 4,  'harga_beli' => 35400, 'harga_jual' => 37000, 'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-048', 'nama_barang' => 'Pensil',                         'kategori' => 'Rokok',                   'satuan' => 'Bungkus', 'stok' => 12,  'stok_minimum' => 4,  'harga_beli' => 29000, 'harga_jual' => 31000, 'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-049', 'nama_barang' => 'Sampoerna',                      'kategori' => 'Rokok',                   'satuan' => 'Bungkus', 'stok' => 20,  'stok_minimum' => 6,  'harga_beli' => 35400, 'harga_jual' => 37000, 'tanggal_kadaluarsa' => now()->addMonths(6)],
            ['kode_barang' => 'BRG-050', 'nama_barang' => 'Marlboro',                       'kategori' => 'Rokok',                   'satuan' => 'Bungkus', 'stok' => 12,  'stok_minimum' => 4,  'harga_beli' => 38700, 'harga_jual' => 40000, 'tanggal_kadaluarsa' => now()->addMonths(6)],
        ];

        $stokService = new \App\Services\StokService();

        foreach ($barangs as $b) {
            // Stok awal dibuat sebagai batch supaya barang & batch tetap sinkron.
            $stok       = $b['stok'];
            $kadaluarsa = $b['tanggal_kadaluarsa']->toDateString();
            unset($b['stok'], $b['tanggal_kadaluarsa']);

            $barang = Barang::create($b + ['stok' => 0]);
            $stokService->masuk($barang, $stok, $kadaluarsa);
        }
    }
}