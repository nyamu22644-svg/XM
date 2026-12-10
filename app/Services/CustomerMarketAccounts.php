<?php

namespace App\Services;

use App\Enums\ForexAccountStatus;
use App\Models\ForexAccount;
use App\Models\User;
use Illuminate\Support\Collection;

class CustomerMarketAccounts
{
    public function __construct(private readonly TradingPlatformClient $tradingPlatform)
    {
    }

    public function forUser(int $userId): Collection
    {
        $user = User::find($userId);
        $accounts = ForexAccount::with('schema')
            ->where('user_id', $userId)
            ->where('status', ForexAccountStatus::Ongoing)
            ->whereIn('account_type', ['real', 'demo'])
            ->orderByDesc('created_at')
            ->get();

        $terminalMetrics = collect();
        if ($user?->crm_customer_ref && $accounts->contains(fn (ForexAccount $account) => filled($account->trading_account_id))) {
            try {
                $terminalMetrics = collect($this->tradingPlatform->listCustomerAccounts((string) $user->crm_customer_ref))
                    ->keyBy(fn (array $account) => (string) ($account['id'] ?? ''));
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return $accounts->map(function (ForexAccount $account) use ($terminalMetrics) {
                $isDemo = strtolower((string) $account->account_type) === 'demo';
                // Demo values are intentionally stored in the customer database so a balance
                // selected on one device is immediately the balance on every other device.
                // Real accounts still use their terminal snapshot when one is available.
                $mt5Account = $account->login ? get_mt5_account($account->login) : null;
                $liveBalance = $mt5Account?->Balance ?? null;
                $liveEquity = $mt5Account?->Equity ?? null;
                $terminalAccount = filled($account->trading_account_id)
                    ? $terminalMetrics->get((string) $account->trading_account_id)
                    : null;
                $terminalBalance = $terminalAccount['balance'] ?? $terminalAccount['Balance'] ?? null;
                $terminalEquity = $terminalAccount['equity'] ?? $terminalAccount['Equity'] ?? null;
                $balance = $isDemo
                    ? (is_numeric($account->balance) ? (float) $account->balance : 1000.0)
                    : (is_numeric($terminalBalance) ? (float) $terminalBalance : (is_numeric($liveBalance) ? (float) $liveBalance : (is_numeric($account->balance) ? (float) $account->balance : null)));
                $equity = $isDemo
                    ? (is_numeric($account->equity) ? (float) $account->equity : $balance)
                    : (is_numeric($terminalEquity) ? (float) $terminalEquity : (is_numeric($liveEquity) ? (float) $liveEquity : (is_numeric($account->equity) ? (float) $account->equity : null)));

                return [
                    'id' => (string) $account->id,
                    'label' => $account->schema?->title ?: $account->account_name ?: __('Trading account'),
                    'number' => $account->trading_account_number ?: $account->login,
                    'environment' => $isDemo ? 'D' : 'R',
                    'currency' => strtoupper((string) $account->currency),
                    'balance' => $balance,
                    'profit_loss' => $balance !== null && $equity !== null ? $equity - $balance : null,
                ];
            })
            ->values();
    }
}
