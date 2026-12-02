<?php

namespace App\Services;

use App\Models\Account;
use App\Models\SavingsGoal;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

class FinanceSummaryService
{
    public function __construct(
        private readonly BudgetService $budgetService
    ) {
    }

    public function getDashboardData(User $user, int $month, int $year): array
    {
        $periodStart = Carbon::create($year, $month, 1)->startOfMonth();
        $periodEnd = $periodStart->copy()->endOfMonth();

        $prevStart = $periodStart->copy()->subMonth()->startOfMonth();
        $prevEnd = $prevStart->copy()->endOfMonth();

        // 1. Total Saldo across all accounts (includes initial_balance + all income - expense + transfers)
        $accounts = Account::forUser($user->id)->orderBy('name')->get();
        $totalBalance = round((float) $accounts->sum('current_balance'), 2);
        $totalInitialBalance = round((float) $accounts->sum('initial_balance'), 2);

        // 2 & 3. Income & Expense for selected month/year (Transfers excluded!)
        $totalIncome = $this->sumTransactions($user->id, Transaction::TYPE_INCOME, $periodStart, $periodEnd);
        $totalExpense = $this->sumTransactions($user->id, Transaction::TYPE_EXPENSE, $periodStart, $periodEnd);
        $netBalance = round($totalIncome - $totalExpense, 2);

        $prevIncome = $this->sumTransactions($user->id, Transaction::TYPE_INCOME, $prevStart, $prevEnd);
        $prevExpense = $this->sumTransactions($user->id, Transaction::TYPE_EXPENSE, $prevStart, $prevEnd);

        // 4. Budget Summary for selected month/year
        $budgetSummary = $this->budgetService->summarizeForPeriod($user, $month, $year);

        // 5. Total Savings (Accumulated across savings goals)
        $savingsGoals = SavingsGoal::forUser($user->id)->orderBy('created_at', 'desc')->get();
        $totalSavings = round((float) $savingsGoals->sum('current_amount'), 2);

        // Ratios & Rates (zero-division safe)
        $savingsRate = $totalIncome > 0 ? round(($netBalance / $totalIncome) * 100, 1) : 0.0;
        $expenseRate = $totalIncome > 0 ? round(($totalExpense / $totalIncome) * 100, 1) : 0.0;

        $daysInPeriod = $periodStart->daysInMonth;
        $dailyExpenseAvg = $daysInPeriod > 0 ? round($totalExpense / $daysInPeriod, 2) : 0.0;

        // Comparisons vs previous month
        $incomeChangePct = $this->calculateChangePercentage($totalIncome, $prevIncome);
        $expenseChangePct = $this->calculateChangePercentage($totalExpense, $prevExpense);

        // Expense breakdown by category
        $expenseByCategory = $this->getCategoryBreakdown($user->id, Transaction::TYPE_EXPENSE, $periodStart, $periodEnd);
        $topExpenseCategory = $expenseByCategory->first();

        // Recent transactions
        $recentTransactions = Transaction::query()
            ->with(['category', 'account', 'destinationAccount'])
            ->forUser($user->id)
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->limit(8)
            ->get();

        // Charts
        $charts = $this->buildDashboardCharts($user, $month, $year, $totalInitialBalance, $expenseByCategory);

        return [
            'month' => $month,
            'year' => $year,
            'period_label' => $periodStart->translatedFormat('F Y'),
            'stats' => [
                'total_balance' => $totalBalance,
                'total_income' => $totalIncome,
                'total_expense' => $totalExpense,
                'net_balance' => $netBalance,
                'remaining_budget' => $budgetSummary['total_remaining'],
                'total_budget' => $budgetSummary['total_budget'],
                'budget_usage_percentage' => $budgetSummary['usage_percentage'],
                'total_savings' => $totalSavings,
                'savings_rate' => $savingsRate,
                'expense_rate' => $expenseRate,
                'daily_expense_avg' => $dailyExpenseAvg,
                'prev_income' => $prevIncome,
                'prev_expense' => $prevExpense,
                'income_change_pct' => $incomeChangePct,
                'expense_change_pct' => $expenseChangePct,
            ],
            'top_expense_category' => $topExpenseCategory,
            'expense_by_category' => $expenseByCategory,
            'recent_transactions' => $recentTransactions,
            'accounts' => $accounts,
            'budget_items' => $budgetSummary['items']->take(5),
            'savings_goals' => $savingsGoals->take(4),
            'charts' => $charts,
        ];
    }

    public function getReportData(User $user, string $filterType, ?string $dateFrom = null, ?string $dateTo = null, ?int $month = null, ?int $year = null): array
    {
        [$start, $end, $prevStart, $prevEnd, $periodLabel] = $this->resolveReportPeriod(
            $filterType,
            $dateFrom,
            $dateTo,
            $month,
            $year
        );

        $totalIncome = $this->sumTransactions($user->id, Transaction::TYPE_INCOME, $start, $end);
        $totalExpense = $this->sumTransactions($user->id, Transaction::TYPE_EXPENSE, $start, $end);
        $netBalance = round($totalIncome - $totalExpense, 2);

        $prevIncome = $this->sumTransactions($user->id, Transaction::TYPE_INCOME, $prevStart, $prevEnd);
        $prevExpense = $this->sumTransactions($user->id, Transaction::TYPE_EXPENSE, $prevStart, $prevEnd);
        $prevNet = round($prevIncome - $prevExpense, 2);

        $daysCount = max(1, $start->diffInDays($end) + 1);
        $dailyExpenseAvg = round($totalExpense / $daysCount, 2);
        $savingsRate = $totalIncome > 0 ? round(($netBalance / $totalIncome) * 100, 1) : 0.0;

        $expenseByCategory = $this->getCategoryBreakdown($user->id, Transaction::TYPE_EXPENSE, $start, $end);
        $incomeByCategory = $this->getCategoryBreakdown($user->id, Transaction::TYPE_INCOME, $start, $end);

        $transactions = Transaction::query()
            ->with(['category', 'account', 'destinationAccount'])
            ->forUser($user->id)
            ->whereBetween('transaction_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        // Daily or monthly chart series depending on period span
        $chartSeries = $this->buildPeriodSeries($user->id, $start, $end);

        return [
            'filter_type' => $filterType,
            'start_date' => $start,
            'end_date' => $end,
            'prev_start_date' => $prevStart,
            'prev_end_date' => $prevEnd,
            'period_label' => $periodLabel,
            'days_count' => $daysCount,
            'summary' => [
                'total_income' => $totalIncome,
                'total_expense' => $totalExpense,
                'net_balance' => $netBalance,
                'daily_expense_avg' => $dailyExpenseAvg,
                'savings_rate' => $savingsRate,
                'prev_income' => $prevIncome,
                'prev_expense' => $prevExpense,
                'prev_net' => $prevNet,
                'income_change_pct' => $this->calculateChangePercentage($totalIncome, $prevIncome),
                'expense_change_pct' => $this->calculateChangePercentage($totalExpense, $prevExpense),
                'transaction_count' => $transactions->count(),
            ],
            'expense_by_category' => $expenseByCategory,
            'income_by_category' => $incomeByCategory,
            'transactions' => $transactions,
            'chart_series' => $chartSeries,
        ];
    }

    private function buildDashboardCharts(
        User $user,
        int $month,
        int $year,
        float $totalInitialBalance,
        Collection $expenseByCategory
    ): array {
        // 1. Income vs Expense (12 months of selected year)
        $yearStart = Carbon::create($year, 1, 1)->startOfMonth();
        $yearEnd = Carbon::create($year, 12, 31)->endOfMonth();

        $monthlyTotals = Transaction::query()
            ->forUser($user->id)
            ->whereIn('type', [Transaction::TYPE_INCOME, Transaction::TYPE_EXPENSE])
            ->whereBetween('transaction_date', [$yearStart->toDateString(), $yearEnd->toDateString()])
            ->selectRaw('MONTH(transaction_date) as m, type, SUM(amount) as total')
            ->groupByRaw('MONTH(transaction_date), type')
            ->get();

        $incomeMonthly = array_fill(1, 12, 0.0);
        $expenseMonthly = array_fill(1, 12, 0.0);
        foreach ($monthlyTotals as $row) {
            if ($row->type === Transaction::TYPE_INCOME) {
                $incomeMonthly[(int) $row->m] = round((float) $row->total, 2);
            } else {
                $expenseMonthly[(int) $row->m] = round((float) $row->total, 2);
            }
        }

        $monthLabels = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthLabels[] = Carbon::create($year, $m, 1)->translatedFormat('M');
        }

        // 2. Expense by Category (doughnut)
        $categoryChart = [
            'labels' => $expenseByCategory->pluck('name')->values()->all(),
            'data' => $expenseByCategory->pluck('total')->map(fn ($v) => round((float) $v, 2))->values()->all(),
            'colors' => $expenseByCategory->pluck('color')->values()->all(),
        ];

        // 3. Balance Progression (up to end of selected month/year across 12 months of selected year)
        $balanceBeforeYear = $totalInitialBalance
            + $this->sumTransactionsBefore($user->id, Transaction::TYPE_INCOME, $yearStart)
            - $this->sumTransactionsBefore($user->id, Transaction::TYPE_EXPENSE, $yearStart);

        $runningBalance = $balanceBeforeYear;
        $balanceLabels = [];
        $balanceData = [];
        for ($m = 1; $m <= 12; $m++) {
            $runningBalance += ($incomeMonthly[$m] - $expenseMonthly[$m]);
            $balanceLabels[] = Carbon::create($year, $m, 1)->translatedFormat('M Y');
            $balanceData[] = round($runningBalance, 2);
        }

        // 4. Cash Flow (daily inside selected month & year)
        $monthStart = Carbon::create($year, $month, 1)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();
        $dailyRows = Transaction::query()
            ->forUser($user->id)
            ->whereIn('type', [Transaction::TYPE_INCOME, Transaction::TYPE_EXPENSE])
            ->whereBetween('transaction_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->selectRaw('DATE(transaction_date) as d, type, SUM(amount) as total')
            ->groupByRaw('DATE(transaction_date), type')
            ->get();

        $dailyMap = [];
        foreach ($dailyRows as $row) {
            $dailyMap[$row->d][$row->type] = round((float) $row->total, 2);
        }

        $cashFlowLabels = [];
        $cashFlowIncome = [];
        $cashFlowExpense = [];
        $cashFlowNet = [];
        foreach (CarbonPeriod::create($monthStart, $monthEnd) as $day) {
            $key = $day->toDateString();
            $inc = $dailyMap[$key][Transaction::TYPE_INCOME] ?? 0.0;
            $exp = $dailyMap[$key][Transaction::TYPE_EXPENSE] ?? 0.0;
            $cashFlowLabels[] = $day->format('d');
            $cashFlowIncome[] = $inc;
            $cashFlowExpense[] = $exp;
            $cashFlowNet[] = round($inc - $exp, 2);
        }

        return [
            'income_expense' => [
                'labels' => $monthLabels,
                'income' => array_values($incomeMonthly),
                'expense' => array_values($expenseMonthly),
            ],
            'expense_category' => $categoryChart,
            'balance_progression' => [
                'labels' => $balanceLabels,
                'data' => $balanceData,
            ],
            'cash_flow' => [
                'labels' => $cashFlowLabels,
                'income' => $cashFlowIncome,
                'expense' => $cashFlowExpense,
                'net' => $cashFlowNet,
            ],
        ];
    }

    private function buildPeriodSeries(int $userId, Carbon $start, Carbon $end): array
    {
        $days = $start->diffInDays($end) + 1;

        if ($days <= 45) {
            $rows = Transaction::query()
                ->forUser($userId)
                ->whereIn('type', [Transaction::TYPE_INCOME, Transaction::TYPE_EXPENSE])
                ->whereBetween('transaction_date', [$start->toDateString(), $end->toDateString()])
                ->selectRaw('DATE(transaction_date) as bucket, type, SUM(amount) as total')
                ->groupByRaw('DATE(transaction_date), type')
                ->get();

            $map = [];
            foreach ($rows as $row) {
                $map[$row->bucket][$row->type] = round((float) $row->total, 2);
            }

            $labels = [];
            $income = [];
            $expense = [];
            foreach (CarbonPeriod::create($start, $end) as $date) {
                $k = $date->toDateString();
                $labels[] = $date->format('d M');
                $income[] = $map[$k][Transaction::TYPE_INCOME] ?? 0.0;
                $expense[] = $map[$k][Transaction::TYPE_EXPENSE] ?? 0.0;
            }

            return compact('labels', 'income', 'expense');
        }

        $rows = Transaction::query()
            ->forUser($userId)
            ->whereIn('type', [Transaction::TYPE_INCOME, Transaction::TYPE_EXPENSE])
            ->whereBetween('transaction_date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw("DATE_FORMAT(transaction_date, '%Y-%m') as bucket, type, SUM(amount) as total")
            ->groupByRaw("DATE_FORMAT(transaction_date, '%Y-%m'), type")
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $map[$row->bucket][$row->type] = round((float) $row->total, 2);
        }

        $labels = [];
        $income = [];
        $expense = [];
        $cursor = $start->copy()->startOfMonth();
        $endMonth = $end->copy()->startOfMonth();
        while ($cursor->lessThanOrEqualTo($endMonth)) {
            $k = $cursor->format('Y-m');
            $labels[] = $cursor->translatedFormat('M Y');
            $income[] = $map[$k][Transaction::TYPE_INCOME] ?? 0.0;
            $expense[] = $map[$k][Transaction::TYPE_EXPENSE] ?? 0.0;
            $cursor->addMonth();
        }

        return compact('labels', 'income', 'expense');
    }

    private function getCategoryBreakdown(int $userId, string $type, Carbon $start, Carbon $end): Collection
    {
        $rows = Transaction::query()
            ->join('categories', 'categories.id', '=', 'transactions.category_id')
            ->where('transactions.user_id', $userId)
            ->where('transactions.type', $type)
            ->whereBetween('transactions.transaction_date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('categories.id, categories.name, categories.color, categories.icon, SUM(transactions.amount) as total, COUNT(transactions.id) as tx_count')
            ->groupBy('categories.id', 'categories.name', 'categories.color', 'categories.icon')
            ->orderByDesc('total')
            ->get();

        $grandTotal = (float) $rows->sum('total');

        return $rows->map(function ($row) use ($grandTotal) {
            $total = round((float) $row->total, 2);
            return [
                'id' => (int) $row->id,
                'name' => $row->name,
                'color' => $row->color ?: '#1e3a8a',
                'icon' => $row->icon ?: 'tag',
                'total' => $total,
                'count' => (int) $row->tx_count,
                'percentage' => $grandTotal > 0 ? round(($total / $grandTotal) * 100, 1) : 0.0,
            ];
        });
    }

    private function sumTransactions(int $userId, string $type, Carbon $start, Carbon $end): float
    {
        return round((float) Transaction::query()
            ->forUser($userId)
            ->where('type', $type)
            ->whereBetween('transaction_date', [$start->toDateString(), $end->toDateString()])
            ->sum('amount'), 2);
    }

    private function sumTransactionsBefore(int $userId, string $type, Carbon $date): float
    {
        return round((float) Transaction::query()
            ->forUser($userId)
            ->where('type', $type)
            ->whereDate('transaction_date', '<', $date->toDateString())
            ->sum('amount'), 2);
    }

    private function calculateChangePercentage(float $current, float $previous): ?float
    {
        if ($previous <= 0.0) {
            return $current > 0.0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    private function resolveReportPeriod(
        string $filterType,
        ?string $dateFrom,
        ?string $dateTo,
        ?int $month,
        ?int $year
    ): array {
        $now = now();
        $month = $month ?: (int) $now->month;
        $year = $year ?: (int) $now->year;

        switch ($filterType) {
            case 'daily':
                $date = $dateFrom ? Carbon::parse($dateFrom) : $now->copy();
                $start = $date->copy()->startOfDay();
                $end = $date->copy()->endOfDay();
                $prevStart = $date->copy()->subDay()->startOfDay();
                $prevEnd = $date->copy()->subDay()->endOfDay();
                $label = 'Harian - ' . $start->translatedFormat('d F Y');
                break;

            case 'weekly':
                $base = $dateFrom ? Carbon::parse($dateFrom) : $now->copy();
                $start = $base->copy()->startOfWeek();
                $end = $base->copy()->endOfWeek();
                $prevStart = $start->copy()->subWeek();
                $prevEnd = $end->copy()->subWeek();
                $label = 'Mingguan (' . $start->format('d M') . ' - ' . $end->format('d M Y') . ')';
                break;

            case 'yearly':
                $start = Carbon::create($year, 1, 1)->startOfYear();
                $end = $start->copy()->endOfYear();
                $prevStart = $start->copy()->subYear()->startOfYear();
                $prevEnd = $prevStart->copy()->endOfYear();
                $label = 'Tahunan - ' . $year;
                break;

            case 'custom':
                $start = $dateFrom ? Carbon::parse($dateFrom)->startOfDay() : $now->copy()->startOfMonth();
                $end = $dateTo ? Carbon::parse($dateTo)->endOfDay() : $now->copy()->endOfDay();
                if ($end->lessThan($start)) {
                    [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
                }
                $spanDays = $start->diffInDays($end) + 1;
                $prevEnd = $start->copy()->subDay()->endOfDay();
                $prevStart = $prevEnd->copy()->subDays($spanDays - 1)->startOfDay();
                $label = 'Periode ' . $start->format('d M Y') . ' - ' . $end->format('d M Y');
                break;

            case 'monthly':
            default:
                $start = Carbon::create($year, $month, 1)->startOfMonth();
                $end = $start->copy()->endOfMonth();
                $prevStart = $start->copy()->subMonth()->startOfMonth();
                $prevEnd = $prevStart->copy()->endOfMonth();
                $label = 'Bulanan - ' . $start->translatedFormat('F Y');
                break;
        }

        return [$start, $end, $prevStart, $prevEnd, $label];
    }
}
