<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

class LaporanExport implements FromCollection, WithHeadings, WithStyles, WithColumnWidths, WithTitle, WithEvents
{
    protected $dataKeluar;
    protected $dataMasuk;
    protected $totalMasuk;
    protected $totalKeluar;
    protected $bulan;
    protected $tahun;

    public function __construct($dataKeluar, $dataMasuk, $totalMasuk = 0, $totalKeluar = 0, $bulan = null, $tahun = null)
    {
        $this->dataKeluar  = $dataKeluar;
        $this->dataMasuk   = $dataMasuk;
        $this->totalMasuk  = $totalMasuk;
        $this->totalKeluar = $totalKeluar;
        $this->bulan       = $bulan ?? date('n');
        $this->tahun       = $tahun ?? date('Y');
    }

    public function collection()
    {
        $rows = collect();

        // === TABEL BARANG MASUK DULU ===
        $rows->push(['__HEADER_MASUK__', '', '', '']);

        foreach ($this->dataMasuk as $item) {
            $item = is_array($item) ? $item : (array) $item;
            $rows->push([
                $item['Nama Barang']  ?? '-',
                $item['Kategori']     ?? '-',
                $item['Total Masuk']  ?? 0,
                'Rp ' . number_format($item['Total Nilai'] ?? 0, 0, ',', '.'),
            ]);
        }

        // Jarak antar tabel
        $rows->push(['', '', '', '']);
        $rows->push(['', '', '', '']);

        // === TABEL BARANG KELUAR ===
        $rows->push(['__HEADER_KELUAR__', '', '', '']);

        foreach ($this->dataKeluar as $item) {
            $item = is_array($item) ? $item : (array) $item;
            $rows->push([
                $item['Nama Barang']   ?? '-',
                $item['Kategori']      ?? '-',
                $item['Total Terjual'] ?? 0,
                'Rp ' . number_format($item['Total Nilai'] ?? 0, 0, ',', '.'),
            ]);
        }

        // Baris kosong + summary
        $rows->push(['', '', '', '']);
        $rows->push(['TOTAL NILAI MASUK',  '', '', 'Rp ' . number_format($this->totalMasuk,  0, ',', '.')]);
        $rows->push(['TOTAL NILAI KELUAR', '', '', 'Rp ' . number_format($this->totalKeluar, 0, ',', '.')]);
        $rows->push(['SALDO AKHIR',        '', '', 'Rp ' . number_format($this->totalKeluar - $this->totalMasuk, 0, ',', '.')]);

        return $rows;
    }

    public function headings(): array
    {
        return [
            'Nama Barang',
            'Kategori',
            'Total Terjual',
            'Total Nilai (Rp)',
        ];
    }

    public function registerEvents(): array
    {
        $namaBulan = \Carbon\Carbon::createFromDate((int)$this->tahun, (int)$this->bulan, 1)
            ->locale('id')->translatedFormat('F Y');

        $jumlahKeluar = count($this->dataKeluar);
        $jumlahMasuk  = count($this->dataMasuk);

        return [
            AfterSheet::class => function (AfterSheet $event) use ($namaBulan, $jumlahKeluar, $jumlahMasuk) {
            $sheet = $event->sheet->getDelegate();

            // Cari baris marker
            $lastRow = $sheet->getHighestRow();
            $headerMasukRow  = null;
            $headerKeluarRow = null;
            for ($r = 1; $r <= $lastRow; $r++) {
                $val = $sheet->getCell("A{$r}")->getValue();
                if ($val === '__HEADER_MASUK__')  $headerMasukRow  = $r;
                if ($val === '__HEADER_KELUAR__') $headerKeluarRow = $r;
            }

            // Insert 5 baris header di atas
            $sheet->insertNewRowBefore(1, 5);
            $lastRow         += 5;
            $headerMasukRow  += 5;
            $headerKeluarRow += 5;

            // === HEADER KETERANGAN ===
            $sheet->setCellValue('A1', 'SEFORA');
            $sheet->mergeCells('A1:D1');
            $sheet->getStyle('A1')->applyFromArray([
                'font'      => ['bold' => true, 'size' => 14],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            $sheet->setCellValue('A2', 'Surabaya');
            $sheet->mergeCells('A2:D2');
            $sheet->getStyle('A2')->applyFromArray([
                'font'      => ['bold' => true, 'size' => 12],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            $sheet->setCellValue('A3', 'INVENTORY DETAILS');
            $sheet->mergeCells('A3:D3');
            $sheet->getStyle('A3')->applyFromArray([
                'font'      => ['bold' => true, 'size' => 12],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            $sheet->setCellValue('A4', $namaBulan);
            $sheet->mergeCells('A4:D4');
            $sheet->getStyle('A4')->applyFromArray([
                'font'      => ['italic' => true, 'size' => 11],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            foreach ([1, 2, 3, 4] as $r) {
                $sheet->getRowDimension($r)->setRowHeight(17);
            }
            $sheet->getRowDimension(5)->setRowHeight(14);

            // === TABEL BARANG MASUK (hijau) ===
            $sheet->setCellValue("A{$headerMasukRow}", 'Nama Barang');
            $sheet->setCellValue("B{$headerMasukRow}", 'Kategori');
            $sheet->setCellValue("C{$headerMasukRow}", 'Total Masuk');
            $sheet->setCellValue("D{$headerMasukRow}", 'Total Nilai (Rp)');
            $sheet->getStyle("A{$headerMasukRow}:D{$headerMasukRow}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF'], 'size' => 11],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF27AE60']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getRowDimension($headerMasukRow)->setRowHeight(25);

            // Judul section masuk
            $titleMasukRow = $headerMasukRow - 1;
            $sheet->setCellValue("A{$titleMasukRow}", 'BARANG MASUK');
            $sheet->mergeCells("A{$titleMasukRow}:D{$titleMasukRow}");
            $sheet->getStyle("A{$titleMasukRow}")->applyFromArray([
                'font'      => ['bold' => true, 'size' => 12, 'color' => ['argb' => 'FF1A6B3C']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
            ]);

            // Zebra stripe masuk
            $startMasuk = $headerMasukRow + 1;
            $endMasuk   = $startMasuk + $jumlahMasuk - 1;
            for ($i = $startMasuk; $i <= $endMasuk; $i++) {
                $color = ($i % 2 === 0) ? 'FFEAFAF1' : 'FFFFFFFF';
                $sheet->getStyle("A{$i}:D{$i}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $color]],
                ]);
            }
            $sheet->getStyle("A{$headerMasukRow}:D{$endMasuk}")->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFE9ECEF']]],
            ]);

            // === TABEL BARANG KELUAR (merah) ===
            $sheet->setCellValue("A{$headerKeluarRow}", 'Nama Barang');
            $sheet->setCellValue("B{$headerKeluarRow}", 'Kategori');
            $sheet->setCellValue("C{$headerKeluarRow}", 'Total Terjual');
            $sheet->setCellValue("D{$headerKeluarRow}", 'Total Nilai (Rp)');
            $sheet->getStyle("A{$headerKeluarRow}:D{$headerKeluarRow}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF'], 'size' => 11],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFC0392B']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getRowDimension($headerKeluarRow)->setRowHeight(25);

            // Judul section keluar
            $titleKeluarRow = $headerKeluarRow - 1;
            $sheet->setCellValue("A{$titleKeluarRow}", 'BARANG KELUAR');
            $sheet->mergeCells("A{$titleKeluarRow}:D{$titleKeluarRow}");
            $sheet->getStyle("A{$titleKeluarRow}")->applyFromArray([
                'font'      => ['bold' => true, 'size' => 12, 'color' => ['argb' => 'FF96281B']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
            ]);

            // Zebra stripe keluar
            $startKeluar = $headerKeluarRow + 1;
            $endKeluar   = $startKeluar + $jumlahKeluar - 1;
            for ($i = $startKeluar; $i <= $endKeluar; $i++) {
                $color = ($i % 2 === 0) ? 'FFFDF2F2' : 'FFFFFFFF';
                $sheet->getStyle("A{$i}:D{$i}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $color]],
                ]);
            }

            // Summary rows
            $summaryStart = $endKeluar + 2;
            $summaryEnd   = $summaryStart + 2;
            $summaryRows  = [
                $summaryStart     => 'FFFDEBD0',
                $summaryStart + 1 => 'FFEAFAF1',
                $summaryEnd       => 'FFFDEDEC',
            ];
            foreach ($summaryRows as $row => $color) {
                $sheet->getStyle("A{$row}:D{$row}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 11],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $color]],
                ]);
            }
            $sheet->getStyle("A{$summaryEnd}:D{$summaryEnd}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['argb' => 'FF96281B'], 'size' => 12],
            ]);

            // Border tabel keluar + summary
            $sheet->getStyle("A{$headerKeluarRow}:D{$summaryEnd}")->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFE9ECEF']]],
            ]);
        },
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [];
    }

    public function title(): string
    {
        $namaBulan = \Carbon\Carbon::createFromDate((int)$this->tahun, (int)$this->bulan, 1)
            ->locale('id')->translatedFormat('F Y');
        return 'Laporan ' . $namaBulan;
    }

    public function columnWidths(): array
    {
        return [
            'A' => 35,
            'B' => 20,
            'C' => 15,
            'D' => 20,
        ];
    }
}