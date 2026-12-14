<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Pembuat workbook XLSX untuk export laporan admin.
 *
 * Hanya menangani presentasi spreadsheet (judul sheet, styling header MERSO,
 * lebar kolom, format angka/tanggal, filter & freeze pane).
 * Data selalu berasal dari AdminReportService sehingga perhitungan laporan
 * tidak berubah oleh export ini.
 */
class AdminReportExcelExporter
{
    /** Warna identitas MERSO (navy #303489 dari tailwind theme). */
    private const HEADER_FILL = 'FF303489';

    private const MONEY_FORMAT = '"Rp"#,##0';

    private const INTEGER_FORMAT = '#,##0';

    private const DATE_FORMAT = 'dd mmmm yyyy';

    /**
     * @param  Collection<int, array<string, mixed>>  $rows  Baris dari AdminReportService::salesExportRows()
     */
    public function salesSpreadsheet(Collection $rows): Spreadsheet
    {
        $dataRows = $rows->map(fn (array $row) => [
            // PhpSpreadsheet 5 tidak mengonversi objek tanggal secara otomatis;
            // tulis serial Excel agar benar-benar menjadi sel tanggal numerik.
            ExcelDate::dateTimeToExcel(Carbon::parse($row['date'])),
            (int) $row['orders'],
            (float) $row['revenue'],
            (float) $row['product_sales'],
            (float) $row['shipping_cost'],
            (float) $row['discount_amount'],
        ])->all();

        return $this->buildSpreadsheet(
            'Laporan Penjualan',
            ['Tanggal', 'Transaksi Lunas', 'Pendapatan Total', 'Penjualan Produk', 'Ongkir', 'Diskon'],
            $dataRows,
            [
                self::DATE_FORMAT,    // Tanggal
                self::INTEGER_FORMAT, // Transaksi Lunas
                self::MONEY_FORMAT,   // Pendapatan Total
                self::MONEY_FORMAT,   // Penjualan Produk
                self::MONEY_FORMAT,   // Ongkir
                self::MONEY_FORMAT,   // Diskon
            ],
        );
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows  Baris dari AdminReportService::topProductsForExport()
     */
    public function topProductsSpreadsheet(Collection $rows): Spreadsheet
    {
        $dataRows = $rows->map(fn (array $row) => [
            (string) $row['product_name'],
            (string) $row['product_sku'],
            (int) $row['quantity'],
            (int) $row['transactions'],
            (float) $row['revenue'],
        ])->all();

        return $this->buildSpreadsheet(
            'Produk Terlaris',
            ['Produk', 'SKU', 'Terjual', 'Transaksi', 'Pendapatan Produk'],
            $dataRows,
            [
                '@',                  // Produk (teks)
                '@',                  // SKU (teks, agar tidak terinterpretasi angka)
                self::INTEGER_FORMAT, // Terjual
                self::INTEGER_FORMAT, // Transaksi
                self::MONEY_FORMAT,   // Pendapatan Produk
            ],
        );
    }

    /**
     * @param  Collection<int, \App\Models\User>  $customers  Pelanggan terfilter dengan agregat paid_orders_count,
     *                                                        paid_total_spending, dan last_transaction_at (dari CustomerController)
     */
    public function customersSpreadsheet(Collection $customers): Spreadsheet
    {
        $dataRows = $customers->map(fn ($customer) => [
            (string) $customer->name,
            (string) $customer->email,
            (string) ($customer->phone ?? ''),
            $customer->created_at ? ExcelDate::dateTimeToExcel($customer->created_at) : null,
            (int) ($customer->paid_orders_count ?? 0),
            (float) ($customer->paid_total_spending ?? 0),
            $customer->last_transaction_at
                ? ExcelDate::dateTimeToExcel(Carbon::parse($customer->last_transaction_at))
                : null,
        ])->all();

        return $this->buildSpreadsheet(
            'Pelanggan',
            ['Nama', 'Email', 'Telepon', 'Tanggal Bergabung', 'Jumlah Transaksi Lunas', 'Total Belanja Lunas', 'Tanggal Pesanan Terakhir'],
            $dataRows,
            [
                '@',                  // Nama (teks)
                '@',                  // Email (teks)
                '@',                  // Telepon (teks, agar angka nol di awal tidak hilang)
                self::DATE_FORMAT,    // Tanggal Bergabung
                self::INTEGER_FORMAT, // Jumlah Transaksi Lunas
                self::MONEY_FORMAT,   // Total Belanja Lunas
                self::DATE_FORMAT,    // Tanggal Pesanan Terakhir
            ],
        );
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $dataRows
     * @param  array<int, string>  $columnFormats
     */
    private function buildSpreadsheet(string $title, array $headers, array $dataRows, array $columnFormats): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($title);

        $lastColumn = count($headers);

        foreach ($headers as $index => $header) {
            $sheet->setCellValue([$index + 1, 1], $header);
        }

        foreach ($dataRows as $rowIndex => $row) {
            foreach ($row as $columnIndex => $value) {
                $sheet->setCellValue([$columnIndex + 1, $rowIndex + 2], $value);
            }
        }

        $this->applyNumberFormats($sheet, $columnFormats, count($dataRows));
        $this->styleHeader($sheet, $lastColumn);
        $this->autoSizeColumns($sheet, $headers, $dataRows, $columnFormats, $lastColumn);

        $lastColumnLetter = $this->columnLetter($lastColumn);
        $sheet->setAutoFilter("A1:{$lastColumnLetter}1");
        $sheet->freezePane('A2');

        return $spreadsheet;
    }

    /** @param array<int, string> $columnFormats */
    private function applyNumberFormats(Worksheet $sheet, array $columnFormats, int $dataRowCount): void
    {
        if ($dataRowCount === 0) {
            return;
        }

        foreach ($columnFormats as $index => $format) {
            $column = $this->columnLetter($index + 1);
            $sheet->getStyle("{$column}2:{$column}".($dataRowCount + 1))
                ->getNumberFormat()
                ->setFormatCode($format);
        }
    }

    private function styleHeader(Worksheet $sheet, int $lastColumn): void
    {
        $range = 'A1:'.$this->columnLetter($lastColumn).'1';

        $sheet->getStyle($range)->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFFFF'],
                'size' => 11,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => self::HEADER_FILL],
                'endColor' => ['rgb' => self::HEADER_FILL],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'FF1D5BA8'],
                ],
            ],
        ]);

        $sheet->getRowDimension(1)->setRowHeight(22);
    }

    /**
     * Lebar kolom dihitung dari isi (header & nilai terformat), dibatasi minimum/maksimum
     * agar tetap terbaca rapi tanpa perlu penyesuaian manual di Excel.
     *
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $dataRows
     * @param  array<int, string>  $columnFormats
     */
    private function autoSizeColumns(Worksheet $sheet, array $headers, array $dataRows, array $columnFormats, int $lastColumn): void
    {
        for ($column = 1; $column <= $lastColumn; $column++) {
            $maxLength = mb_strlen($headers[$column - 1]);

            foreach ($dataRows as $row) {
                $maxLength = max($maxLength, mb_strlen($this->displayValue($row[$column - 1] ?? '', $columnFormats[$column - 1] ?? null)));
            }

            $width = min(max($maxLength + 2, 12), 55);
            $sheet->getColumnDimension($this->columnLetter($column))->setWidth($width);
        }
    }

    private function displayValue(mixed $value, ?string $format = null): string
    {
        if ($format !== null && str_contains($format, 'yyyy') && is_numeric($value)) {
            return ExcelDate::excelToDateTimeObject((float) $value)->format('d F Y');
        }

        return match (true) {
            $value instanceof Carbon => $value->format('d M Y'),
            is_float($value) => 'Rp'.number_format($value, 0, ',', '.'),
            default => (string) $value,
        };
    }

    private function columnLetter(int $index): string
    {
        $letter = '';
        $remaining = $index;

        while ($remaining > 0) {
            $letter = chr(65 + (($remaining - 1) % 26)).$letter;
            $remaining = intdiv($remaining - 1, 26);
        }

        return $letter;
    }
}
