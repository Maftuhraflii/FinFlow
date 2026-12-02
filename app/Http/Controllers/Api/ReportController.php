<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\FinanceSummaryService;
use App\Services\Transactions\TransactionService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    private const FILTER_TYPES = ['daily', 'weekly', 'monthly', 'yearly', 'custom'];

    public function __construct(
        private readonly FinanceSummaryService $summaryService,
        private readonly TransactionService $transactionService
    ) {
    }

    public function summary(Request $request): JsonResponse
    {
        $params = $this->validateReportParams($request);
        $report = $this->buildReport($request, $params);

        // Endpoint ringkasan tidak perlu mengirim seluruh koleksi transaksi.
        unset($report['transactions']);

        return response()->json([
            'success' => true,
            'message' => 'Ringkasan laporan berhasil diambil.',
            'data' => $report,
        ]);
    }

    public function transactions(Request $request): JsonResponse
    {
        $params = $this->validateReportParams($request, [
            'search' => ['nullable', 'string', 'max:150'],
            'type' => ['nullable', 'string', 'in:income,expense,transfer'],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'account_id' => ['nullable', 'integer', 'min:1'],
            'sort_by' => ['nullable', 'string', 'in:transaction_date,amount,created_at'],
            'sort_dir' => ['nullable', 'string', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
        ]);

        $report = $this->buildReport($request, $params);

        $filters = [
            'search' => $request->input('search'),
            'type' => $request->input('type'),
            'category_id' => $request->input('category_id'),
            'account_id' => $request->input('account_id'),
            'sort_by' => $request->input('sort_by', 'transaction_date'),
            'sort_dir' => $request->input('sort_dir', 'desc'),
            // Gunakan periode yang sama dengan ringkasan laporan.
            'date_from' => $report['start_date']->toDateString(),
            'date_to' => $report['end_date']->toDateString(),
        ];

        $transactions = $this->transactionService->paginateForUser(
            $request->user(),
            $filters,
            (int) $request->input('per_page', 15)
        );

        return response()->json([
            'success' => true,
            'message' => 'Transaksi laporan berhasil diambil.',
            'data' => $transactions,
            'meta' => [
                'period' => [
                    'filter_type' => $report['filter_type'],
                    'label' => $report['period_label'],
                    'start_date' => $report['start_date']->toDateString(),
                    'end_date' => $report['end_date']->toDateString(),
                ],
                'summary' => $report['summary'],
            ],
        ]);
    }

    private function validateReportParams(Request $request, array $extraRules = []): array
    {
        return $request->validate(array_merge([
            'filter_type' => ['nullable', 'string', 'in:' . implode(',', self::FILTER_TYPES)],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'date_from' => ['nullable', 'date'],
            'date_to' => [
                'nullable',
                'date',
                function (string $attribute, $value, Closure $fail) use ($request) {
                    if ($request->filled('date_from')
                        && strtotime((string) $value) < strtotime((string) $request->input('date_from'))) {
                        $fail('Tanggal akhir tidak boleh sebelum tanggal awal.');
                    }
                },
            ],
        ], $extraRules));
    }

    private function buildReport(Request $request, array $params = []): array
    {
        $filterType = (string) ($params['filter_type'] ?? 'monthly');

        if (!in_array($filterType, self::FILTER_TYPES, true)) {
            $filterType = 'monthly';
        }

        $month = (int) ($params['month'] ?? now()->month);
        $year = (int) ($params['year'] ?? now()->year);

        return $this->summaryService->getReportData(
            $request->user(),
            $filterType,
            $params['date_from'] ?? null,
            $params['date_to'] ?? null,
            $month,
            $year
        );
    }
}
