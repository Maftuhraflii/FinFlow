<?php

namespace App\Services\Transactions\Strategies;

use App\Models\Transaction;
use Illuminate\Validation\ValidationException;

class TransferTransactionStrategy extends AbstractTransactionStrategy
{
    public function getType(): string
    {
        return Transaction::TYPE_TRANSFER;
    }

    public function apply(Transaction $transaction): void
    {
        $this->processTransfer($transaction, false);
    }

    public function revert(Transaction $transaction): void
    {
        $this->processTransfer($transaction, true);
    }

    private function processTransfer(Transaction $transaction, bool $isRevert): void
    {
        $amount = $this->assertPositiveAmount($transaction);
        $sourceId = (int) $transaction->account_id;
        $destId = (int) $transaction->destination_account_id;

        if (!$destId || $sourceId === $destId) {
            throw ValidationException::withMessages([
                'destination_account_id' => 'Rekening tujuan harus dipilih dan berbeda dari rekening sumber.',
            ]);
        }

        // Lock in deterministic ID order to prevent database deadlocks
        $firstId = min($sourceId, $destId);
        $secondId = max($sourceId, $destId);

        $firstAccount = $this->lockAccount($firstId, (int) $transaction->user_id);
        $secondAccount = $this->lockAccount($secondId, (int) $transaction->user_id);

        $source = $firstAccount->id === $sourceId ? $firstAccount : $secondAccount;
        $destination = $firstAccount->id === $destId ? $firstAccount : $secondAccount;

        $sign = $isRevert ? -1 : 1;
        $this->adjustBalance($source, -$amount * $sign);
        $this->adjustBalance($destination, $amount * $sign);
    }
}
