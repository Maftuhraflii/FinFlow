<?php

namespace App\Http\Controllers;

use App\Http\Requests\SavingsContributionRequest;
use App\Http\Requests\SavingsGoalRequest;
use App\Models\Account;
use App\Models\SavingsContribution;
use App\Models\SavingsGoal;
use App\Services\SavingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SavingsGoalController extends Controller
{
    public function __construct(
        private readonly SavingsService $savingsService
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $goals = SavingsGoal::forUser($user->id)
            ->with(['account', 'contributions' => fn ($q) => $q->with('account')->latest('contribution_date')->latest('id')])
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 WHEN status = 'paused' THEN 1 ELSE 2 END")
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function (SavingsGoal $goal) {
                return [
                    'goal' => $goal,
                    'estimation' => $this->savingsService->estimateCompletion($goal),
                ];
            });

        $totalTarget = (float) $goals->sum(fn ($item) => (float) $item['goal']->target_amount);
        $totalSaved = (float) $goals->sum(fn ($item) => (float) $item['goal']->current_amount);

        return view('savings.index', [
            'goalItems' => $goals,
            'accounts' => Account::forUser($user->id)->where('status', 'active')->orderBy('name')->get(),
            'totalTarget' => $totalTarget,
            'totalSaved' => $totalSaved,
            'overallProgress' => $totalTarget > 0 ? round(min(100, ($totalSaved / $totalTarget) * 100), 1) : 0.0,
            'completedCount' => $goals->filter(fn ($item) => $item['goal']->status === 'completed')->count(),
        ]);
    }

    public function store(SavingsGoalRequest $request): RedirectResponse
    {
        $this->authorize('create', SavingsGoal::class);

        $goal = $this->savingsService->createGoal($request->user(), $request->validated());

        return back()->with('success', 'Target tabungan "' . $goal->name . '" berhasil ditambahkan.');
    }

    public function show(Request $request, SavingsGoal $saving): View
    {
        $this->authorize('view', $saving);

        $saving->load(['account', 'contributions' => fn ($q) => $q->with(['account', 'transaction'])->orderBy('contribution_date', 'desc')->orderBy('id', 'desc')]);

        return view('savings.show', [
            'goal' => $saving,
            'estimation' => $this->savingsService->estimateCompletion($saving),
            'accounts' => Account::forUser($request->user()->id)->where('status', 'active')->orderBy('name')->get(),
        ]);
    }

    public function update(SavingsGoalRequest $request, SavingsGoal $saving): RedirectResponse
    {
        $this->authorize('update', $saving);

        $updated = $this->savingsService->updateGoal($saving, $request->validated());

        return back()->with('success', 'Target tabungan "' . $updated->name . '" berhasil diperbarui.');
    }

    public function destroy(SavingsGoal $saving): RedirectResponse
    {
        $this->authorize('delete', $saving);

        $name = $saving->name;
        $this->savingsService->deleteGoal($saving);

        return redirect()->route('savings.index')
            ->with('success', 'Target tabungan "' . $name . '" berhasil dihapus.');
    }

    public function addContribution(SavingsContributionRequest $request, SavingsGoal $saving): RedirectResponse
    {
        $this->authorize('update', $saving);

        $contribution = $this->savingsService->addContribution($saving, $request->validated());
        $label = $contribution->type === 'deposit' ? 'Setoran' : 'Penarikan';

        return back()->with('success', $label . ' tabungan berhasil dicatat.');
    }

    public function destroyContribution(SavingsGoal $saving, SavingsContribution $contribution): RedirectResponse
    {
        $this->authorize('update', $saving);

        if ((int) $contribution->savings_goal_id !== (int) $saving->id) {
            abort(404);
        }

        $this->savingsService->deleteContribution($contribution);

        return back()->with('success', 'Riwayat kontribusi berhasil dihapus dan saldo target diperbarui.');
    }
}
