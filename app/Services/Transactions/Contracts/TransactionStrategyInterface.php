<?php

namespace App\Services\Transactions\Contracts;

use App\Models\Transaction;

interface TransactionStrategyInterface
{
    public function getType(): string;

    public function apply(Transaction $transaction): void;

    public function revert(Transaction $transaction): void;
}
