<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminReportExcelExporter;
use App\Services\AdminReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, AdminReportService $reports): View
    {
        $period = $this->resolvePeriod($request, $reports);

        $report = $reports->buildReport($period['from'], $period['to']);

        return view('admin.reports.index', [
            'report' => $report,
            'preset' => $period['preset'],
            'presetLabel' => $period['label'],
            'presets' => AdminReportService::PRESETS,
            'dateFrom' => $request->query('date_from', $period['from']->toDateString()),
            'dateTo' => $request->query('date_to', $period['to']->toDateString()),
        ]);
    }

    /** Export XLSX penjualan harian untuk periode yang sama dengan halaman laporan. */
    public function exportSales(Request $request, AdminReportService $reports, AdminReportExcelExporter $excel): StreamedResponse
    {
        $period = $this->resolvePeriod($request, $reports);

        return $this->xlsxResponse(
            $excel->salesSpreadsheet($reports->salesExportRows($period['from'], $period['to'])),
            'laporan-penjualan-'.$this->periodStamp($period['from'], $period['to']).'.xlsx',
        );
    }

    /** Export XLSX daftar produk terlaris untuk periode yang sama dengan halaman laporan. */
    public function exportTopProducts(Request $request, AdminReportService $reports, AdminReportExcelExporter $excel): StreamedResponse
    {
        $period = $this->resolvePeriod($request, $reports);

        return $this->xlsxResponse(
            $excel->topProductsSpreadsheet($reports->topProductsForExport($period['from'], $period['to'])),
            'produk-terlaris-'.$this->periodStamp($period['from'], $period['to']).'.xlsx',
        );
    }

    /**
     * Validasi parameter dan normalisasi periode — dipakai bersama oleh halaman
     * laporan maupun kedua export agar filternya selalu konsisten.
     *
     * @return array{from: Carbon, to: Carbon, preset: string, label: string}
     */
    private function resolvePeriod(Request $request, AdminReportService $reports): array
    {
        $validated = $request->validate([
            'period' => ['nullable', 'string', 'in:'.implode(',', array_keys(AdminReportService::PRESETS))],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]);

        $preset = $validated['period'] ?? null;

        // Preset eksplisit selalu menang; bila hanya tanggal yang dikirim
        // (tanpa parameter period) maka diperlakukan sebagai periode kustom.
        if ($preset === null && ($request->query('date_from') !== null || $request->query('date_to') !== null)) {
            $preset = 'custom';
        }

        return $reports->resolvePeriod(
            $preset,
            $validated['date_from'] ?? null,
            $validated['date_to'] ?? null,
        );
    }

    private function xlsxResponse(Spreadsheet $spreadsheet, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($spreadsheet) {
            try {
                (new XlsxWriter($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function periodStamp(Carbon $from, Carbon $to): string
    {
        return $from->format('Ymd').'-'.$to->format('Ymd');
    }
}
