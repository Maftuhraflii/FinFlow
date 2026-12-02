<?php

namespace App\Http\Controllers;

use App\Http\Requests\BudgetRequest;
use App\Models\Budget;
use App\Models\Category;
use App\Services\BudgetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BudgetController extends Controller
{
    public function __construct(
        private readonly BudgetService $budgetService
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $month = $request->filled('month') ? (int) $request->input('month') : (int) now()->month;
        $year = $request->filled('year') ? (int) $request->input('year') : (int) now()->year;
        $showAll = $request->boolean('all');

        $budgets = $showAll
            ? $this->budgetService->getBudgetsWithUsage($user)
            : $this->budgetService->getBudgetsWithUsage($user, $month, $year);

        $totalBudget = (float) $budgets->sum('total_amount');
        $totalSpent = (float) $budgets->sum('spent_amount');
        $totalRemaining = round($totalBudget - $totalSpent, 2);
        $overallPercentage = $totalBudget > 0 ? round(($totalSpent / $totalBudget) * 100, 1) : 0.0;

        return view('budgets.index', [
            'budgets' => $budgets,
            'month' => $month,
            'year' => $year,
            'showAll' => $showAll,
            'expenseCategories' => Category::forUser($user->id)->where('type', 'expense')->orderBy('name')->get(),
            'totalBudget' => $totalBudget,
            'totalSpent' => $totalSpent,
            'totalRemaining' => $totalRemaining,
            'overallPercentage' => $overallPercentage,
            'warningCount' => $budgets->where('status', 'warning')->count(),
            'overBudgetCount' => $budgets->where('status', 'over_budget')->count(),
        ]);
    }

    public function store(BudgetRequest $request): RedirectResponse
    {
        $this->authorize('create', Budget::class);

        $this->budgetService->create($request->user(), $request->validated());

        return back()->with('success', 'Anggaran berhasil ditambahkan.');
    }

    public function update(BudgetRequest $request, Budget $budget): RedirectResponse
    {
        $this->authorize('update', $budget);

        $this->budgetService->update($budget, $request->validated());

        return back()->with('success', 'Anggaran berhasil diperbarui.');
    }

    public function destroy(Budget $budget): RedirectResponse
    {
        $this->authorize('delete', $budget);

        $this->budgetService->delete($budget);

        return back()->with('success', 'Anggaran berhasil dihapus.');
    }
}
