<?php

namespace App\Services\Transactions\Strategies;

use App\Models\Transaction;

class ExpenseTransactionStrategy extends AbstractTransactionStrategy
{
    public function getType(): string
    {
        return Transaction::TYPE_EXPENSE;
    }

    public function apply(Transaction $transaction): void
    {
        $amount = $this->assertPositiveAmount($transaction);
        $account = $this->lockAccount((int) $transaction->account_id, (int) $transaction->user_id);
        $this->adjustBalance($account, -$amount);
    }

    public function revert(Transaction $transaction): void
    {
        $amount = $this->assertPositiveAmount($transaction);
        $account = $this->lockAccount((int) $transaction->account_id, (int) $transaction->user_id);
        $this->adjustBalance($account, $amount);
    }
}
