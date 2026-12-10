<?php

namespace App\Services;

use App\Enums\KYCStatus;
use App\Models\ForexAccount;
use App\Models\ForexSchema;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class TradingAccountProvisioner
{
    public function __construct(private TradingPlatformClient $platform)
    {
    }

    public function create(User $user, ForexSchema $schema, string $environment, string $leverage, string $accountName, string $idempotencyKey): array
    {
        $environment = strtoupper($environment);
        $requiredKyc = $environment === 'REAL' ? KYCStatus::Level2->value : KYCStatus::Level1->value;
        if ((int) ($user->status ?? 0) === 0) {
            throw new \InvalidArgumentException('Your CRM account is blocked from opening trading accounts.');
        }
        if ((int) ($user->kyc ?? 0) < $requiredKyc) {
            throw new \InvalidArgumentException($environment === 'REAL'
                ? 'Level 2 verification is required to open a Real account.'
                : 'Level 1 verification is required to open a Demo account.');
        }
        if (!$schema->status || $schema->trader_type !== setting('active_trader_type', 'features')) {
            throw new \InvalidArgumentException('This account type is no longer available.');
        }
        if ((float) ($schema->min_amount ?? 0) > (float) user_balance(null, $user->id)) {
            throw new \InvalidArgumentException('Your CRM wallet does not meet the minimum balance required for this account type.');
        }
        $accountType = strtolower($environment);
        $schemaAccountCount = ForexAccount::where('user_id', $user->id)
            ->where('forex_schema_id', $schema->id)
            ->where('account_type', $accountType)
            ->whereNotNull('trading_account_id')
            ->count();
        if ($schema->account_limit && $schemaAccountCount >= (int) $schema->account_limit) {
            throw new \InvalidArgumentException('You have reached the account limit for this account type.');
        }
        $totalLimit = (int) setting('forex_account_create_limit', 'forex_account_settings');
        if ((int) ($user->account_limit ?? 0) > $totalLimit) {
            $totalLimit = (int) $user->account_limit;
        }
        $totalAccountCount = ForexAccount::where('user_id', $user->id)
            ->where('account_type', $accountType)
            ->whereNotNull('trading_account_id')
            ->count();
        if ($totalLimit > 0 && $totalAccountCount >= $totalLimit) {
            throw new \InvalidArgumentException('You have reached the account limit for this environment.');
        }
        if (strlen($idempotencyKey) < 16 || strlen($idempotencyKey) > 128) {
            throw new \InvalidArgumentException('The account request could not be verified. Reload the page and try again.');
        }

        $groupCode = $environment === 'REAL'
            ? $schema->trading_real_group_code
            : $schema->trading_demo_group_code;
        if (!$groupCode) {
            throw new \InvalidArgumentException('This account type is not configured for the selected environment.');
        }

        $supportedLeverages = array_map('trim', explode(',', (string) $schema->leverage));
        if (!in_array($leverage, $supportedLeverages, true) || !is_numeric($leverage) || (float) $leverage < 1) {
            throw new \InvalidArgumentException('Select a leverage offered by this account type.');
        }

        $group = collect($this->platform->listAccountGroups($environment))
            ->first(fn ($item) => ($item['code'] ?? null) === $groupCode);
        if (!$group || strtoupper((string) ($group['environment'] ?? '')) !== $environment) {
            throw new \InvalidArgumentException('The configured trading group is not active for this environment.');
        }
        if (empty($group['base_currency_code']) || empty($group['account_mode'])) {
            throw new \InvalidArgumentException('The configured trading group is missing its currency or account mode.');
        }
        $demoAmount = $environment === 'DEMO' ? (float) ($schema->demo_deposit_amount ?? 0) : 0;
        if ($demoAmount > 0 && (
            ($schema->demo_min_deposit_amount !== null && $demoAmount < (float) $schema->demo_min_deposit_amount)
            || ($schema->demo_max_deposit_amount !== null && $demoAmount > (float) $schema->demo_max_deposit_amount)
        )) {
            throw new \InvalidArgumentException('The configured initial Demo balance is outside this account type’s allowed range. Contact support.');
        }
        if (empty($user->crm_customer_ref)) {
            $user->forceFill(['crm_customer_ref' => (string) Str::uuid()])->save();
        }

        $account = $this->platform->createAccount([
            'crmCustomerRef' => $user->crm_customer_ref,
            'environment' => $environment,
            'accountGroupCode' => $groupCode,
            'currency' => strtoupper((string) $group['base_currency_code']),
            'accountMode' => strtoupper((string) $group['account_mode']),
            'leverage' => $leverage,
        ], $idempotencyKey);

        if (empty($account['id']) || empty($account['accountNumber'])) {
            throw new RuntimeException('The trading platform returned an incomplete account response.');
        }

        $forexAccount = DB::transaction(function () use ($user, $schema, $environment, $leverage, $accountName, $groupCode, $group, $account) {
            $existing = ForexAccount::where('trading_account_id', $account['id'])->first();
            if ($existing && (int) $existing->user_id !== (int) $user->id) {
                throw new RuntimeException('The trading account is already linked to another CRM customer.');
            }
            if ($existing) {
                return $existing;
            }

            $forexAccount = new ForexAccount();
            $forexAccount->forceFill([
                'user_id' => $user->id,
                'forex_schema_id' => $schema->id,
                'account_name' => $accountName,
                'login' => (string) $account['accountNumber'],
                'account_type' => strtolower($environment),
                'trading_platform' => 'Orfinex Terminal',
                'group' => $groupCode,
                'currency' => strtoupper((string) $group['base_currency_code']),
                'leverage' => (float) $leverage,
                'balance' => (float) ($account['balance'] ?? 0),
                'equity' => (float) ($account['equity'] ?? 0),
                'free_margin' => (float) ($account['freeMargin'] ?? 0),
                'meta' => json_encode(['source' => 'orfinex-terminal']),
                'status' => 'ongoing',
                'trader_type' => 'orfinex',
                'trading_account_id' => $account['id'],
                'trading_account_number' => (string) $account['accountNumber'],
                'trading_environment' => $environment,
                'trading_platform_status' => $account['status'] ?? 'ACTIVE',
            ])->save();

            return $forexAccount;
        });

        $demoFundingWarning = null;
        if ($demoAmount > 0) {
            try {
                $this->platform->postBalanceOperation($account['id'], [
                    'type' => 'CREDIT',
                    'amount' => (string) $schema->demo_deposit_amount,
                    'currency' => strtoupper((string) $group['base_currency_code']),
                    'crmReference' => 'demo-initial-'.$account['id'],
                    'approvedAt' => now()->toIso8601String(),
                ], hash('sha256', 'demo-initial:'.$account['id']));
            } catch (\Throwable $exception) {
                report($exception);
                $demoFundingWarning = 'The Demo account was created, but its initial virtual balance could not be applied. Contact support before trading.';
            }
        }

        return [
            'account' => $forexAccount,
            'loginPassword' => $account['loginPassword'] ?? null,
            'demoFundingWarning' => $demoFundingWarning,
        ];
    }
}
