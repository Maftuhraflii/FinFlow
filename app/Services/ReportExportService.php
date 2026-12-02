<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportService
{
    public function exportPdf(User $user, array $reportData): Response
    {
        $pdf = Pdf::loadView('reports.pdf', [
            'user' => $user,
            'report' => $reportData,
        ])->setPaper('a4', 'portrait');

        $filename = 'laporan-keuangan-' . now()->format('Ymd-His') . '.pdf';

        return $pdf->download($filename);
    }

    public function exportExcel(User $user, array $reportData): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Keuangan');

        // Header Banner
        $sheet->setCellValue('A1', 'LAPORAN KEUANGAN PRIBADI');
        $sheet->mergeCells('A1:G1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF0F294A');
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $sheet->setCellValue('A2', 'Pengguna: ' . $user->name . ' (' . $user->email . ')');
        $sheet->setCellValue('A3', 'Periode: ' . $reportData['period_label']);

        // Summary Block
        $summary = $reportData['summary'];
        $sheet->setCellValue('A5', 'Ringkasan Keuangan');
        $sheet->getStyle('A5')->getFont()->setBold(true)->setSize(12);

        $summaryRows = [
            ['Total Pemasukan', $summary['total_income']],
            ['Total Pengeluaran', $summary['total_expense']],
            ['Saldo Bersih', $summary['net_balance']],
            ['Rata-rata Pengeluaran Harian', $summary['daily_expense_avg']],
            ['Persentase Tabungan (%)', $summary['savings_rate']],
        ];

        $row = 6;
        foreach ($summaryRows as [$label, $value]) {
            $sheet->setCellValue("A{$row}", $label);
            $sheet->setCellValue("B{$row}", $value);
            if (!str_contains($label, '%')) {
                $sheet->getStyle("B{$row}")->getNumberFormat()->setFormatCode('#,##0.00');
            }
            $row++;
        }

        // Transactions Table
        $headerRow = $row + 1;
        $headers = ['Tanggal', 'Judul Transaksi', 'Jenis', 'Kategori', 'Rekening', 'Metode', 'Nominal (Rp)'];
        foreach ($headers as $idx => $heading) {
            $col = chr(65 + $idx);
            $sheet->setCellValue("{$col}{$headerRow}", $heading);
        }
        $sheet->getStyle("A{$headerRow}:G{$headerRow}")->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle("A{$headerRow}:G{$headerRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF1E3A8A');

        $txRow = $headerRow + 1;
        foreach ($reportData['transactions'] as $tx) {
            $accountName = $tx->account?->name ?? '-';
            if ($tx->type === Transaction::TYPE_TRANSFER && $tx->destinationAccount) {
                $accountName .= ' -> ' . $tx->destinationAccount->name;
            }

            $sheet->setCellValue("A{$txRow}", $tx->transaction_date->format('Y-m-d'));
            $sheet->setCellValue("B{$txRow}", $tx->title);
            $sheet->setCellValue("C{$txRow}", $tx->type_label);
            $sheet->setCellValue("D{$txRow}", $tx->category?->name ?? ($tx->type === 'transfer' ? 'Transfer' : '-'));
            $sheet->setCellValue("E{$txRow}", $accountName);
            $sheet->setCellValue("F{$txRow}", $tx->payment_method ?? '-');
            $sheet->setCellValue("G{$txRow}", (float) $tx->amount);
            $sheet->getStyle("G{$txRow}")->getNumberFormat()->setFormatCode('#,##0.00');
            $txRow++;
        }

        foreach (range('A', 'G') as $columnId) {
            $sheet->getColumnDimension($columnId)->setAutoSize(true);
        }

        $filename = 'laporan-keuangan-' . now()->format('Ymd-His') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
