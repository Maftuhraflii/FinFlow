<?php

namespace App\Services;

use App\Models\Account;
use App\Models\SavingsContribution;
use App\Models\SavingsGoal;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Transactions\TransactionService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SavingsService
{
    public function __construct(
        private readonly TransactionService $transactionService
    ) {
    }

    public function createGoal(User $user, array $data): SavingsGoal
    {
        $accountId = !empty($data['account_id']) ? (int) $data['account_id'] : null;
        if ($accountId && !Account::forUser($user->id)->whereKey($accountId)->exists()) {
            throw ValidationException::withMessages(['account_id' => 'Rekening tidak valid.']);
        }

        $initialAmount = round((float) ($data['initial_amount'] ?? 0), 2);
        $targetAmount = round((float) $data['target_amount'], 2);

        return DB::transaction(function () use ($user, $data, $accountId, $initialAmount, $targetAmount) {
            $status = $data['status'] ?? ($initialAmount >= $targetAmount && $targetAmount > 0 ? 'completed' : 'active');

            $goal = SavingsGoal::create([
                'user_id' => $user->id,
                'name' => trim((string) $data['name']),
                'target_amount' => $targetAmount,
                'current_amount' => 0,
                'start_date' => $data['start_date'] ?? now()->toDateString(),
                'target_date' => $data['target_date'] ?? null,
                'account_id' => $accountId,
                'description' => $data['description'] ?? null,
                'status' => $status,
                'color' => $data['color'] ?? '#1e3a8a',
                'icon' => $data['icon'] ?? 'target',
            ]);

            if ($initialAmount > 0) {
                $this->addContribution($goal, [
                    'type' => 'deposit',
                    'amount' => $initialAmount,
                    'contribution_date' => $goal->start_date->toDateString(),
                    'notes' => 'Saldo awal target tabungan',
                ]);
            }

            return $goal->refresh();
        });
    }

    public function updateGoal(SavingsGoal $goal, array $data): SavingsGoal
    {
        $accountId = !empty($data['account_id']) ? (int) $data['account_id'] : null;
        if ($accountId && !Account::forUser($goal->user_id)->whereKey($accountId)->exists()) {
            throw ValidationException::withMessages(['account_id' => 'Rekening tidak valid.']);
        }

        $targetAmount = round((float) $data['target_amount'], 2);
        $status = $data['status'] ?? $goal->status;
        if ((float) $goal->current_amount >= $targetAmount && $targetAmount > 0 && $status === 'active') {
            $status = 'completed';
        }

        $goal->update([
            'name' => trim((string) $data['name']),
            'target_amount' => $targetAmount,
            'start_date' => $data['start_date'],
            'target_date' => $data['target_date'] ?? null,
            'account_id' => $accountId,
            'description' => $data['description'] ?? null,
            'status' => $status,
            'color' => $data['color'] ?? $goal->color,
            'icon' => $data['icon'] ?? $goal->icon,
        ]);

        return $goal->refresh();
    }

    public function deleteGoal(SavingsGoal $goal): void
    {
        DB::transaction(function () use ($goal) {
            $contributions = $goal->contributions()->whereNotNull('transaction_id')->get();
            foreach ($contributions as $contribution) {
                if ($contribution->transaction) {
                    $this->transactionService->delete($contribution->transaction, true);
                }
            }

            $goal->delete();
        });
    }

    public function addContribution(SavingsGoal $goal, array $data): SavingsContribution
    {
        return DB::transaction(function () use ($goal, $data) {
            $lockedGoal = SavingsGoal::query()->whereKey($goal->id)->lockForUpdate()->firstOrFail();

            $type = $data['type'] ?? 'deposit';
            $amount = round((float) $data['amount'], 2);
            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Nominal kontribusi harus lebih dari nol.']);
            }

            if ($type === 'withdraw' && $amount > (float) $lockedGoal->current_amount) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal penarikan melebihi saldo tabungan yang terkumpul.',
                ]);
            }

            $sourceAccountId = !empty($data['account_id']) ? (int) $data['account_id'] : null;
            if ($sourceAccountId && !Account::forUser($lockedGoal->user_id)->whereKey($sourceAccountId)->exists()) {
                throw ValidationException::withMessages(['account_id' => 'Rekening sumber tidak valid.']);
            }

            $transactionId = null;
            $destinationAccountId = $lockedGoal->account_id ? (int) $lockedGoal->account_id : null;

            // Only create an inter-account transfer when both a source account and a distinct goal savings account are present
            // and the user explicitly requested moving funds between accounts — preventing any double-balance mutation.
            if (!empty($data['create_transfer']) && $sourceAccountId && $destinationAccountId && $sourceAccountId !== $destinationAccountId) {
                $fromId = $type === 'deposit' ? $sourceAccountId : $destinationAccountId;
                $toId = $type === 'deposit' ? $destinationAccountId : $sourceAccountId;

                $tx = $this->transactionService->create($lockedGoal->user, [
                    'title' => ($type === 'deposit' ? 'Tabungan: ' : 'Penarikan Tabungan: ') . $lockedGoal->name,
                    'type' => Transaction::TYPE_TRANSFER,
                    'amount' => $amount,
                    'account_id' => $fromId,
                    'destination_account_id' => $toId,
                    'transaction_date' => $data['contribution_date'] ?? now()->toDateString(),
                    'payment_method' => 'Transfer Bank',
                    'notes' => $data['notes'] ?? null,
                ]);
                $transactionId = $tx->id;
            }

            $contribution = SavingsContribution::create([
                'user_id' => $lockedGoal->user_id,
                'savings_goal_id' => $lockedGoal->id,
                'account_id' => $sourceAccountId,
                'transaction_id' => $transactionId,
                'type' => $type,
                'amount' => $amount,
                'contribution_date' => $data['contribution_date'] ?? now()->toDateString(),
                'notes' => $data['notes'] ?? null,
            ]);

            $this->recalculateGoalAmount($lockedGoal);

            return $contribution;
        });
    }

    public function deleteContribution(SavingsContribution $contribution): void
    {
        DB::transaction(function () use ($contribution) {
            $goal = SavingsGoal::query()->whereKey($contribution->savings_goal_id)->lockForUpdate()->firstOrFail();

            if ($contribution->transaction) {
                $this->transactionService->delete($contribution->transaction, true);
            }

            $contribution->delete();
            $this->recalculateGoalAmount($goal);
        });
    }

    public function recalculateGoalAmount(SavingsGoal $goal): SavingsGoal
    {
        $deposits = (float) SavingsContribution::query()
            ->where('savings_goal_id', $goal->id)
            ->where('type', 'deposit')
            ->sum('amount');

        $withdraws = (float) SavingsContribution::query()
            ->where('savings_goal_id', $goal->id)
            ->where('type', 'withdraw')
            ->sum('amount');

        $net = max(0.0, round($deposits - $withdraws, 2));
        $goal->current_amount = $net;

        if ($goal->status !== 'paused') {
            $goal->status = ($net >= (float) $goal->target_amount && (float) $goal->target_amount > 0)
                ? 'completed'
                : 'active';
        }

        $goal->save();

        return $goal;
    }

    public function estimateCompletion(SavingsGoal $goal): array
    {
        $remaining = $goal->remaining_amount;
        if ($remaining <= 0) {
            return [
                'is_completed' => true,
                'estimated_date' => null,
                'monthly_rate' => 0.0,
                'required_monthly' => 0.0,
                'status_text' => 'Target telah tercapai',
            ];
        }

        $start = $goal->start_date ? Carbon::parse($goal->start_date) : Carbon::parse($goal->created_at);
        $daysElapsed = max(1, $start->diffInDays(now()) + 1);
        $monthsElapsed = max(1.0, $daysElapsed / 30.0);

        $currentAmount = (float) $goal->current_amount;
        $dailyRate = $currentAmount > 0 ? ($currentAmount / $daysElapsed) : 0.0;
        $monthlyRate = $currentAmount > 0 ? round($currentAmount / $monthsElapsed, 2) : 0.0;

        $estimatedDate = null;
        if ($dailyRate > 0) {
            $daysNeeded = (int) ceil($remaining / $dailyRate);
            $estimatedDate = now()->addDays(min($daysNeeded, 36500));
        }

        $requiredMonthly = 0.0;
        $onTrack = null;
        if ($goal->target_date) {
            $daysLeft = max(1, now()->diffInDays(Carbon::parse($goal->target_date), false));
            $monthsLeft = max(1.0, $daysLeft / 30.0);
            $requiredMonthly = round($remaining / $monthsLeft, 2);
            if ($estimatedDate) {
                $onTrack = $estimatedDate->lessThanOrEqualTo(Carbon::parse($goal->target_date));
            }
        }

        return [
            'is_completed' => false,
            'estimated_date' => $estimatedDate,
            'monthly_rate' => $monthlyRate,
            'required_monthly' => $requiredMonthly,
            'on_track' => $onTrack,
            'status_text' => $estimatedDate
                ? 'Estimasi tercapai ' . $estimatedDate->translatedFormat('d M Y')
                : 'Tambahkan kontribusi rutin untuk estimasi',
        ];
    }
}
