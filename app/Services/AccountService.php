<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountService
{
    public function create(User $user, array $data): Account
    {
        $initialBalance = round((float) ($data['initial_balance'] ?? 0), 2);

        return Account::create([
            'user_id' => $user->id,
            'name' => trim((string) $data['name']),
            'type' => $data['type'],
            'initial_balance' => $initialBalance,
            'current_balance' => $initialBalance,
            'description' => $data['description'] ?? null,
            'status' => $data['status'] ?? 'active',
            'color' => $data['color'] ?? '#1e3a8a',
            'icon' => $data['icon'] ?? 'wallet',
        ]);
    }

    public function update(Account $account, array $data): Account
    {
        return DB::transaction(function () use ($account, $data) {
            $account->update([
                'name' => trim((string) ($data['name'] ?? $account->name)),
                'type' => $data['type'] ?? $account->type,
                'initial_balance' => round((float) ($data['initial_balance'] ?? $account->initial_balance), 2),
                'description' => array_key_exists('description', $data)
                    ? $data['description']
                    : $account->description,
                'status' => $data['status'] ?? $account->status,
                'color' => $data['color'] ?? $account->color,
                'icon' => $data['icon'] ?? $account->icon,
            ]);

            return $this->recalculateBalance($account);
        });
    }

    public function delete(Account $account): void
    {
        if ($account->hasTransactions()) {
            throw ValidationException::withMessages([
                'account' => 'Rekening tidak dapat dihapus karena sudah memiliki riwayat transaksi. Anda dapat menonaktifkannya melalui menu Edit.',
            ]);
        }

        $account->delete();
    }

    /**
     * Saldo Akhir = Saldo Awal + Pemasukan - Pengeluaran + Transfer Masuk - Transfer Keluar
     */
    public function recalculateBalance(Account $account): Account
    {
        $locked = Account::query()->whereKey($account->id)->lockForUpdate()->firstOrFail();

        $income = (float) Transaction::query()
            ->where('user_id', $locked->user_id)
            ->where('account_id', $locked->id)
            ->where('type', Transaction::TYPE_INCOME)
            ->sum('amount');

        $expense = (float) Transaction::query()
            ->where('user_id', $locked->user_id)
            ->where('account_id', $locked->id)
            ->where('type', Transaction::TYPE_EXPENSE)
            ->sum('amount');

        $transferOut = (float) Transaction::query()
            ->where('user_id', $locked->user_id)
            ->where('account_id', $locked->id)
            ->where('type', Transaction::TYPE_TRANSFER)
            ->sum('amount');

        $transferIn = (float) Transaction::query()
            ->where('user_id', $locked->user_id)
            ->where('destination_account_id', $locked->id)
            ->where('type', Transaction::TYPE_TRANSFER)
            ->sum('amount');

        $locked->current_balance = round(
            (float) $locked->initial_balance + $income - $expense + $transferIn - $transferOut,
            2
        );
        $locked->save();

        return $locked;
    }

    public function getAccountLedgerSummary(Account $account): array
    {
        $income = (float) Transaction::query()
            ->where('user_id', $account->user_id)
            ->where('account_id', $account->id)
            ->where('type', Transaction::TYPE_INCOME)
            ->sum('amount');

        $expense = (float) Transaction::query()
            ->where('user_id', $account->user_id)
            ->where('account_id', $account->id)
            ->where('type', Transaction::TYPE_EXPENSE)
            ->sum('amount');

        $transferOut = (float) Transaction::query()
            ->where('user_id', $account->user_id)
            ->where('account_id', $account->id)
            ->where('type', Transaction::TYPE_TRANSFER)
            ->sum('amount');

        $transferIn = (float) Transaction::query()
            ->where('user_id', $account->user_id)
            ->where('destination_account_id', $account->id)
            ->where('type', Transaction::TYPE_TRANSFER)
            ->sum('amount');

        return [
            'initial_balance' => (float) $account->initial_balance,
            'total_income' => $income,
            'total_expense' => $expense,
            'transfer_in' => $transferIn,
            'transfer_out' => $transferOut,
            'current_balance' => (float) $account->current_balance,
        ];
    }
}
