<?php

namespace App\Services\Transactions\Strategies;

use App\Models\Account;
use App\Models\Transaction;
use App\Services\Transactions\Contracts\TransactionStrategyInterface;
use Illuminate\Validation\ValidationException;

abstract class AbstractTransactionStrategy implements TransactionStrategyInterface
{
    protected function lockAccount(int $accountId, int $userId): Account
    {
        $account = Account::query()
            ->where('id', $accountId)
            ->where('user_id', $userId)
            ->lockForUpdate()
            ->first();

        if (!$account) {
            throw ValidationException::withMessages([
                'account_id' => 'Rekening tidak ditemukan atau tidak dimiliki oleh pengguna.',
            ]);
        }

        return $account;
    }

    protected function adjustBalance(Account $account, float $delta): void
    {
        $newBalance = round((float) $account->current_balance + $delta, 2);
        $account->current_balance = $newBalance;
        $account->save();
    }

    protected function assertPositiveAmount(Transaction $transaction): float
    {
        $amount = round((float) $transaction->amount, 2);
        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal transaksi harus lebih besar dari nol.',
            ]);
        }

        return $amount;
    }
}
