<?php

namespace App\Http\Controllers;

use App\Services\FinanceSummaryService;
use App\Services\ReportExportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    public function __construct(
        private readonly FinanceSummaryService $summaryService,
        private readonly ReportExportService $exportService
    ) {
    }

    public function index(Request $request): View
    {
        $report = $this->buildReport($request);

        return view('reports.index', [
            'report' => $report,
            'filterType' => $report['filter_type'],
            'month' => (int) ($request->input('month') ?: now()->month),
            'year' => (int) ($request->input('year') ?: now()->year),
            'dateFrom' => $request->input('date_from', $report['start_date']->toDateString()),
            'dateTo' => $request->input('date_to', $report['end_date']->toDateString()),
        ]);
    }

    public function exportPdf(Request $request): Response
    {
        $report = $this->buildReport($request);

        return $this->exportService->exportPdf($request->user(), $report);
    }

    public function exportExcel(Request $request): Response
    {
        $report = $this->buildReport($request);

        return $this->exportService->exportExcel($request->user(), $report);
    }

    private function buildReport(Request $request): array
    {
        $filterType = $request->input('filter_type', 'monthly');
        if (!in_array($filterType, ['daily', 'weekly', 'monthly', 'yearly', 'custom'], true)) {
            $filterType = 'monthly';
        }

        $month = $request->filled('month') ? max(1, min(12, (int) $request->input('month'))) : (int) now()->month;
        $year = $request->filled('year') ? max(2000, min(2100, (int) $request->input('year'))) : (int) now()->year;

        return $this->summaryService->getReportData(
            $request->user(),
            $filterType,
            $request->input('date_from'),
            $request->input('date_to'),
            $month,
            $year
        );
    }
}
