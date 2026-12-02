<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class BudgetService
{
    public function create(User $user, array $data): Budget
    {
        $payload = $this->normalizeBudgetData($user, $data);

        return Budget::create($payload);
    }

    public function update(Budget $budget, array $data): Budget
    {
        $payload = $this->normalizeBudgetData($budget->user, $data);
        $budget->update($payload);

        return $budget->refresh()->load('category');
    }

    public function delete(Budget $budget): void
    {
        $budget->delete();
    }

    public function getBudgetsWithUsage(User $user, ?int $month = null, ?int $year = null): Collection
    {
        $query = Budget::query()
            ->with('category')
            ->forUser($user->id)
            ->orderBy('start_date', 'desc')
            ->orderBy('id', 'desc');

        if ($month && $year) {
            $periodStart = Carbon::create($year, $month, 1)->startOfMonth()->toDateString();
            $periodEnd = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();
            $query->where('start_date', '<=', $periodEnd)
                ->where('end_date', '>=', $periodStart);
        } elseif ($year) {
            $periodStart = Carbon::create($year, 1, 1)->startOfYear()->toDateString();
            $periodEnd = Carbon::create($year, 12, 31)->endOfYear()->toDateString();
            $query->where('start_date', '<=', $periodEnd)
                ->where('end_date', '>=', $periodStart);
        }

        $budgets = $query->get();

        return $budgets->map(fn (Budget $budget) => $this->computeBudgetMetrics($budget));
    }

    public function computeBudgetMetrics(Budget $budget): array
    {
        $spent = (float) Transaction::query()
            ->where('user_id', $budget->user_id)
            ->where('type', Transaction::TYPE_EXPENSE)
            ->where('category_id', $budget->category_id)
            ->whereBetween('transaction_date', [
                $budget->start_date->toDateString(),
                $budget->end_date->toDateString(),
            ])
            ->sum('amount');

        $total = (float) $budget->amount;
        $remaining = round($total - $spent, 2);
        $percentage = $total > 0 ? round(($spent / $total) * 100, 1) : 0.0;

        if ($percentage >= 100.0) {
            $status = 'over_budget';
            $statusLabel = 'Over Budget';
            $progressColor = 'danger';
        } elseif ($percentage >= 80.0) {
            $status = 'warning';
            $statusLabel = 'Peringatan';
            $progressColor = 'warning';
        } else {
            $status = 'normal';
            $statusLabel = 'Normal';
            $progressColor = 'success';
        }

        return [
            'budget' => $budget,
            'total_amount' => $total,
            'spent_amount' => $spent,
            'remaining_amount' => $remaining,
            'usage_percentage' => $percentage,
            'bar_width' => min(100.0, $percentage),
            'status' => $status,
            'status_label' => $statusLabel,
            'progress_color' => $progressColor,
        ];
    }

    public function summarizeForPeriod(User $user, int $month, int $year): array
    {
        $items = $this->getBudgetsWithUsage($user, $month, $year);

        $totalBudget = (float) $items->sum('total_amount');
        $totalSpent = (float) $items->sum('spent_amount');
        $totalRemaining = round($totalBudget - $totalSpent, 2);
        $usagePercentage = $totalBudget > 0 ? round(($totalSpent / $totalBudget) * 100, 1) : 0.0;

        return [
            'total_budget' => $totalBudget,
            'total_spent' => $totalSpent,
            'total_remaining' => $totalRemaining,
            'usage_percentage' => $usagePercentage,
            'items' => $items,
            'warning_count' => $items->whereIn('status', ['warning', 'over_budget'])->count(),
        ];
    }

    private function normalizeBudgetData(User $user, array $data): array
    {
        $category = Category::forUser($user->id)
            ->where('type', 'expense')
            ->find((int) $data['category_id']);

        if (!$category) {
            throw ValidationException::withMessages([
                'category_id' => 'Kategori anggaran harus berupa kategori pengeluaran milik Anda.',
            ]);
        }

        $periodType = $data['period_type'] ?? 'monthly';
        $month = isset($data['month']) ? (int) $data['month'] : null;
        $year = isset($data['year']) ? (int) $data['year'] : (int) now()->year;

        if ($periodType === 'monthly') {
            $month = $month ?: (int) now()->month;
            $start = Carbon::create($year, $month, 1)->startOfMonth();
            $end = $start->copy()->endOfMonth();
        } elseif ($periodType === 'yearly') {
            $month = null;
            $start = Carbon::create($year, 1, 1)->startOfYear();
            $end = $start->copy()->endOfYear();
        } elseif ($periodType === 'weekly') {
            $month = null;
            $base = !empty($data['start_date']) ? Carbon::parse($data['start_date']) : now();
            $start = $base->copy()->startOfWeek();
            $end = $base->copy()->endOfWeek();
            $year = (int) $start->year;
        } else {
            $start = Carbon::parse($data['start_date']);
            $end = Carbon::parse($data['end_date']);
            $month = (int) $start->month;
            $year = (int) $start->year;
        }

        return [
            'user_id' => $user->id,
            'category_id' => $category->id,
            'amount' => round((float) $data['amount'], 2),
            'period_type' => $periodType,
            'month' => $month,
            'year' => $year,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'notes' => $data['notes'] ?? null,
        ];
    }
}
