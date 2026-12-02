<?php

namespace App\Services\Transactions;

use App\Services\Transactions\Contracts\TransactionStrategyInterface;
use App\Services\Transactions\Strategies\ExpenseTransactionStrategy;
use App\Services\Transactions\Strategies\IncomeTransactionStrategy;
use App\Services\Transactions\Strategies\TransferTransactionStrategy;
use InvalidArgumentException;

class TransactionStrategyResolver
{
    /** @var array<string, TransactionStrategyInterface> */
    private array $strategies = [];

    public function __construct(
        IncomeTransactionStrategy $incomeStrategy,
        ExpenseTransactionStrategy $expenseStrategy,
        TransferTransactionStrategy $transferStrategy
    ) {
        foreach ([$incomeStrategy, $expenseStrategy, $transferStrategy] as $strategy) {
            $this->strategies[$strategy->getType()] = $strategy;
        }
    }

    public function resolve(string $type): TransactionStrategyInterface
    {
        if (!isset($this->strategies[$type])) {
            throw new InvalidArgumentException("Strategi transaksi untuk tipe [{$type}] tidak tersedia.");
        }

        return $this->strategies[$type];
    }
}
