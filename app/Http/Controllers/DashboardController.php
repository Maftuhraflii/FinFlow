<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Services\FinanceSummaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly FinanceSummaryService $summaryService
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $month = (int) ($request->input('month') ?: now()->month);
        $year = (int) ($request->input('year') ?: now()->year);

        $month = max(1, min(12, $month));
        $year = max(2000, min(2100, $year));

        $dashboard = $this->summaryService->getDashboardData($user, $month, $year);

        return view('dashboard.index', [
            'dashboard' => $dashboard,
            'accounts' => Account::forUser($user->id)->where('status', 'active')->orderBy('name')->get(),
            'incomeCategories' => Category::forUser($user->id)->where('type', 'income')->orderBy('name')->get(),
            'expenseCategories' => Category::forUser($user->id)->where('type', 'expense')->orderBy('name')->get(),
            'paymentMethods' => Transaction::PAYMENT_METHODS,
        ]);
    }

    public function chartData(Request $request): JsonResponse
    {
        $month = max(1, min(12, (int) ($request->input('month') ?: now()->month)));
        $year = max(2000, min(2100, (int) ($request->input('year') ?: now()->year)));

        $dashboard = $this->summaryService->getDashboardData($request->user(), $month, $year);

        return response()->json([
            'period_label' => $dashboard['period_label'],
            'stats' => $dashboard['stats'],
            'charts' => $dashboard['charts'],
        ]);
    }
}
