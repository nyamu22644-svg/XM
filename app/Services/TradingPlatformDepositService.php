<?php

namespace App\Services;

use App\Models\ForexAccount;
use App\Models\Transaction;
use RuntimeException;

class TradingPlatformDepositService
{
    public function __construct(private TradingPlatformClient $tradingPlatform)
    {
    }

    public function credit(ForexAccount $account, Transaction $transaction): void
    {
        if (!$account->trading_account_id || !$account->currency) {
            throw new RuntimeException('Trading account mapping or currency is missing.');
        }

        $operation = $this->tradingPlatform->postBalanceOperation(
            (string) $account->trading_account_id,
            [
                'type' => 'CREDIT',
                'amount' => (string) $transaction->final_amount,
                'currency' => strtoupper((string) $account->currency),
                'crmReference' => $transaction->tnx,
                'approvedAt' => now()->toIso8601String(),
            ],
            hash('sha256', 'deposit:'.$transaction->tnx)
        );

        if (!is_array($operation) || ($operation['success'] ?? true) === false
            || in_array(strtoupper((string) ($operation['status'] ?? '')), ['FAILED', 'REJECTED'], true)) {
            throw new RuntimeException('Trading platform did not confirm the deposit operation.');
        }
    }
}
