<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\ForexAccount;
use App\Models\ForexAccountClosureRequest;
use App\Models\ForexSchema;
use App\Models\LeverageUpdate;
use App\Models\TradingAccountTransfer;
use App\Models\User;
use App\Services\ForexApiService;
use App\Services\TradingAccountProvisioner;
use App\Services\TradingPlatformClient;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TradingAccountsController extends Controller
{
    public function manage(int $account, TradingPlatformClient $platform)
    {
        $forexAccount = $this->ownedAccount($account);
        $terminalAccount = null;
        $terminalWarning = null;

        if ($forexAccount->trading_account_id && auth()->user()->crm_customer_ref) {
            try {
                $terminalAccount = collect($platform->listCustomerAccounts((string) auth()->user()->crm_customer_ref))
                    ->firstWhere('id', (string) $forexAccount->trading_account_id);
            } catch (\Throwable $exception) {
                report($exception);
                $terminalWarning = __('Live account information could not be refreshed. Showing the last recorded details.');
            }
        }

        $closureRequest = ForexAccountClosureRequest::where('forex_account_id', $forexAccount->id)
            ->where('user_id', auth()->id())
            ->latest('id')
            ->first();
        $leverageOptions = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) $forexAccount->schema?->leverage)
        )));
        $accountCurrency = strtoupper((string) ($terminalAccount['currency'] ?? $forexAccount->currency));

        return view('customer_portal.user.account-management', [
            'account' => $forexAccount,
            'accounts' => ForexAccount::with('schema')
                ->where('user_id', auth()->id())
                ->whereIn('account_type', ['real', 'demo'])
                ->whereIn('status', [
                    \App\Enums\ForexAccountStatus::Ongoing,
                    \App\Enums\ForexAccountStatus::Pending,
                ])
                ->orderByDesc('id')
                ->get(),
            'terminalAccount' => $terminalAccount,
            'terminalWarning' => $terminalWarning,
            'closureRequest' => $closureRequest,
            'leverageOptions' => $leverageOptions,
            'accountFlag' => $this->currencyFlag($accountCurrency),
            'terminalPasswordResetKey' => (string) Str::uuid(),
            'terminalUrl' => rtrim((string) env('TRADING_TERMINAL_URL'), '/'),
        ]);
    }

    public function rename(Request $request, int $account)
    {
        $validated = $request->validate([
            'account_name' => ['required', 'string', 'max:80'],
        ]);
        $forexAccount = $this->ownedAccount($account);
        $forexAccount->account_name = $validated['account_name'];
        $forexAccount->save();

        return redirect()->route('user.account-management.show', $forexAccount->id)
            ->with('success', __('Account name updated.'));
    }

    public function transfer(int $account)
    {
        $sourceAccount = $this->ownedAccount($account);
        abort_unless($sourceAccount->trading_account_id, 404);

        $destinationAccounts = ForexAccount::where('user_id', auth()->id())
            ->whereNotNull('trading_account_id')
            ->where('status', \App\Enums\ForexAccountStatus::Ongoing)
            ->where('trading_environment', strtoupper((string) $sourceAccount->trading_environment))
            ->where('currency', strtoupper((string) $sourceAccount->currency))
            ->where('id', '!=', $sourceAccount->id)
            ->orderBy('trading_account_number')
            ->get();
        $pendingTransfer = TradingAccountTransfer::where('user_id', auth()->id())
            ->where('source_forex_account_id', $sourceAccount->id)
            ->where('status', 'pending')
            ->latest('id')
            ->first();

        return view('customer_portal.user.account-transfer', [
            'sourceAccount' => $sourceAccount,
            'destinationAccounts' => $destinationAccounts,
            'pendingTransfer' => $pendingTransfer,
            'transferEnabled' => (bool) setting('is_internal_transfer', 'transfer_internal')
                && (bool) auth()->user()->transfer_status || (bool) $pendingTransfer,
            'transferKey' => $pendingTransfer?->idempotency_key ?: (string) Str::uuid(),
            'minimumTransfer' => setting('internal_min_send', 'transfer_internal'),
            'maximumTransfer' => setting('internal_max_send', 'transfer_internal'),
            'terminalUrl' => rtrim((string) env('TRADING_TERMINAL_URL'), '/'),
        ]);
    }

    public function submitTransfer(Request $request, int $account, TradingPlatformClient $platform)
    {
        $validated = $request->validate([
            'destination_account_id' => ['required', 'integer'],
            'amount' => ['required', 'regex:/^\d+(\.\d{1,12})?$/', 'gt:0'],
            'confirm_transfer' => ['accepted'],
            'idempotency_key' => ['required', 'string', 'min:16', 'max:128'],
        ]);

        $user = auth()->user();
        $sourceAccount = $this->ownedAccount($account);
        $destinationAccount = ForexAccount::where('id', $validated['destination_account_id'])
            ->where('user_id', $user->id)
            ->whereNotNull('trading_account_id')
            ->where('status', \App\Enums\ForexAccountStatus::Ongoing)
            ->firstOrFail();

        abort_unless(
            $sourceAccount->trading_account_id
            && $sourceAccount->status === \App\Enums\ForexAccountStatus::Ongoing
            && $destinationAccount->id !== $sourceAccount->id,
            422
        );

        $environment = strtoupper((string) $sourceAccount->trading_environment);
        $currency = strtoupper((string) $sourceAccount->currency);
        if (
            $environment !== strtoupper((string) $destinationAccount->trading_environment)
            || $currency !== strtoupper((string) $destinationAccount->currency)
        ) {
            return back()->withInput()->withErrors([
                'destination_account_id' => __('Choose another active account with the same environment and currency.'),
            ]);
        }

        $amount = BigDecimal::of($validated['amount']);
        $minimum = BigDecimal::of((string) setting('internal_min_send', 'transfer_internal'));
        $maximum = BigDecimal::of((string) setting('internal_max_send', 'transfer_internal'));
        if ($amount->compareTo($minimum) < 0 || $amount->compareTo($maximum) > 0) {
            return back()->withInput()->withErrors([
                'amount' => __('Enter an amount within the allowed transfer range.'),
            ]);
        }

        $idempotencyKey = $validated['idempotency_key'];
        $transfer = TradingAccountTransfer::where('user_id', $user->id)
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($transfer) {
            $sameTransfer = (int) $transfer->source_forex_account_id === (int) $sourceAccount->id
                && (int) $transfer->destination_forex_account_id === (int) $destinationAccount->id
                && $transfer->currency === $currency
                && BigDecimal::of($transfer->getRawOriginal('amount'))->compareTo($amount) === 0;
            if (!$sameTransfer) {
                return redirect()->route('user.account-management.transfer', $sourceAccount->id)
                    ->withErrors(['transfer' => __('This transfer form expired. Review the details and submit it again.')]);
            }
            if ($transfer->status === 'posted') {
                return redirect()->route('user.account-management.show', $sourceAccount->id)
                    ->with('success', __('Your transfer was completed.'));
            }
        } else {
            if (!setting('is_internal_transfer', 'transfer_internal') || !$user->transfer_status) {
                return back()->withInput()->withErrors([
                    'transfer' => __('Internal transfers are not enabled for your profile.'),
                ]);
            }

            $dailyLimit = (int) setting('internal_send_daily_limit', 'transfer_internal');
            $todayTransfers = TradingAccountTransfer::where('user_id', $user->id)
                ->where('status', 'posted')
                ->whereDate('created_at', today())
                ->count();
            if ($todayTransfers >= $dailyLimit) {
                return back()->withInput()->withErrors([
                    'transfer' => __('You have reached the daily transfer limit.'),
                ]);
            }

            $transfer = TradingAccountTransfer::create([
                'user_id' => $user->id,
                'source_forex_account_id' => $sourceAccount->id,
                'destination_forex_account_id' => $destinationAccount->id,
                'amount' => $validated['amount'],
                'currency' => $currency,
                'idempotency_key' => $idempotencyKey,
                'status' => 'pending',
            ]);
        }

        try {
            $result = $platform->transferBetweenAccounts(
                $sourceAccount->trading_account_id,
                [
                    'destinationAccountId' => $destinationAccount->trading_account_id,
                    'amount' => $validated['amount'],
                    'crmReference' => 'crm-transfer-'.$transfer->id,
                ],
                $idempotencyKey
            );
            $transferId = $result['transferId'] ?? $result['id'] ?? null;
            if (!$transferId) {
                throw new \RuntimeException('The trading platform did not return a transfer reference.');
            }
        } catch (\Throwable $exception) {
            report($exception);
            return back()->withInput()->withErrors([
                'transfer' => __('The transfer could not be completed. Retry this same form or contact support.'),
            ]);
        }

        $transfer->update([
            'status' => 'posted',
            'trading_transfer_id' => (string) $transferId,
            'posted_at' => now(),
        ]);

        return redirect()->route('user.account-management.show', $sourceAccount->id)
            ->with('success', __('Your transfer was completed.'));
    }

    public function updateLeverage(Request $request, int $account, TradingPlatformClient $platform, ForexApiService $forexApi)
    {
        $forexAccount = $this->ownedAccount($account);
        $leverageOptions = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) $forexAccount->schema?->leverage)
        )));
        $validated = $request->validate([
            'leverage' => ['required', 'numeric', Rule::in($leverageOptions)],
        ]);

        if ((float) $validated['leverage'] === (float) $forexAccount->leverage) {
            return back()->withErrors(['leverage' => __('This leverage is already set on the account.')]);
        }

        if ($forexAccount->trading_account_id) {
            try {
                $platform->configureAccount(
                    $forexAccount->trading_account_id,
                    ['leverage' => (string) $validated['leverage']],
                    (string) Str::uuid()
                );
            } catch (\Throwable $exception) {
                report($exception);
                return back()->withErrors(['leverage' => __('The leverage could not be updated. Please try again or contact support.')]);
            }

            $forexAccount->leverage = $validated['leverage'];
            $forexAccount->save();

            return redirect()->route('user.account-management.show', $forexAccount->id)
                ->with('success', __('Leverage updated.'));
        }

        if (setting('leverage_approval', 'features') === 'by_admin') {
            LeverageUpdate::updateOrCreate(
                ['user_id' => auth()->id(), 'forex_account_id' => $forexAccount->id],
                [
                    'last_leverage' => $forexAccount->leverage,
                    'updated_leverage' => $validated['leverage'],
                    'status' => 0,
                ]
            );

            return redirect()->route('user.account-management.show', $forexAccount->id)
                ->with('success', __('Your leverage change request has been submitted for review.'));
        }

        try {
            $response = $forexApi->setUserLeverage([
                'login' => $forexAccount->login,
                'leverageAmount' => $validated['leverage'],
            ]);
        } catch (\Throwable $exception) {
            report($exception);
            return back()->withErrors(['leverage' => __('The leverage could not be updated. Please try again or contact support.')]);
        }

        if (empty($response['success'])) {
            return back()->withErrors(['leverage' => __('The trading platform did not confirm the leverage change.')]);
        }

        $forexAccount->leverage = $validated['leverage'];
        $forexAccount->save();

        return redirect()->route('user.account-management.show', $forexAccount->id)
            ->with('success', __('Leverage updated.'));
    }

    public function requestClosure(Request $request, int $account)
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
            'confirm_closure' => ['accepted'],
        ]);

        $forexAccount = DB::transaction(function () use ($account, $validated) {
            $forexAccount = ForexAccount::where('id', $account)
                ->where('user_id', auth()->id())
                ->lockForUpdate()
                ->firstOrFail();
            $pendingRequest = ForexAccountClosureRequest::where('forex_account_id', $forexAccount->id)
                ->where('user_id', auth()->id())
                ->where('status', 'pending')
                ->exists();

            if ($pendingRequest) {
                return null;
            }

            ForexAccountClosureRequest::create([
                'user_id' => auth()->id(),
                'forex_account_id' => $forexAccount->id,
                'status' => 'pending',
                'reason' => $validated['reason'] ?? null,
            ]);

            return $forexAccount;
        });

        if (!$forexAccount) {
            return back()->withErrors(['closure' => __('A closure request for this account is already being reviewed.')]);
        }

        return redirect()->route('user.account-management.show', $forexAccount->id)
            ->with('success', __('Your closure request has been sent for review. Your account remains open until a decision is made.'));
    }

    private function ownedAccount(int $account): ForexAccount
    {
        return ForexAccount::with('schema')
            ->where('id', $account)
            ->where('user_id', auth()->id())
            ->firstOrFail();
    }

    private function currencyFlag(string $currency): string
    {
        $currencyCountries = [
            'USD' => 'US', 'EUR' => 'EU', 'GBP' => 'GB', 'JPY' => 'JP', 'CHF' => 'CH',
            'CAD' => 'CA', 'AUD' => 'AU', 'NZD' => 'NZ', 'CNY' => 'CN', 'HKD' => 'HK',
            'AED' => 'AE', 'ZAR' => 'ZA', 'SGD' => 'SG', 'SEK' => 'SE', 'NOK' => 'NO',
            'DKK' => 'DK', 'PLN' => 'PL', 'TRY' => 'TR',
        ];
        $countryCode = $currencyCountries[$currency] ?? null;

        return $countryCode ? strtolower($countryCode) : '';
    }

    public function index()
    {
        $user = auth()->user();
        $schemas = $this->availableSchemas($user);
        $accounts = ForexAccount::with('schema')
            ->where('user_id', $user->id)
            ->whereNotNull('trading_account_id')
            ->orderByDesc('id')
            ->get();

        return view('customer_portal.user.trading-accounts', [
            'accounts' => $accounts,
            'schemas' => $schemas,
            'terminalUrl' => rtrim((string) env('TRADING_TERMINAL_URL'), '/'),
        ]);
    }

    public function store(Request $request, TradingAccountProvisioner $provisioner)
    {
        $validated = $request->validate([
            'schema_id' => ['required', 'integer'],
            'environment' => ['required', 'in:DEMO,REAL'],
            'leverage' => ['required', 'numeric', 'min:1'],
            'account_name' => ['required', 'string', 'max:80'],
            'idempotency_key' => ['required', 'string', 'min:16', 'max:128'],
        ]);

        $user = auth()->user();
        $schema = $this->availableSchemas($user)->firstWhere('id', (int) $validated['schema_id']);
        if (!$schema) {
            return back()->withInput()->withErrors([
                'schema_id' => __('This account type is not available for your customer profile.'),
            ]);
        }

        try {
            $result = $provisioner->create(
                $user,
                $schema,
                $validated['environment'],
                (string) $validated['leverage'],
                $validated['account_name'],
                $validated['idempotency_key']
            );
        } catch (\InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['account' => $exception->getMessage()]);
        } catch (\Throwable $exception) {
            report($exception);
            return back()->withInput()->withErrors([
                'account' => __('The trading account could not be completed. Check the account group setup or contact support.'),
            ]);
        }

        if ($result['loginPassword']) {
            $request->session()->flash('trading_credentials', [
                'accountNumber' => $result['account']->trading_account_number,
                'password' => $result['loginPassword'],
                'environment' => $result['account']->trading_environment,
            ]);
        } else {
            $request->session()->flash('trading_credentials_notice', __(
                'The account is linked, but its one-time password was already issued and cannot be displayed again. If you did not save it, contact support.'
            ));
        }
        if ($result['demoFundingWarning']) {
            $request->session()->flash('trading_funding_warning', $result['demoFundingWarning']);
        }

        return redirect()->route('user.trading-accounts.index')
            ->with('success', __('Trading account created.'));
    }

    public function resetPassword(Request $request, int $account, TradingPlatformClient $platform)
    {
        $validated = $request->validate([
            'idempotency_key' => ['required', 'string', 'min:16', 'max:128'],
        ]);
        $forexAccount = ForexAccount::where('id', $account)
            ->where('user_id', auth()->id())
            ->whereNotNull('trading_account_id')
            ->firstOrFail();

        try {
            $credentials = $platform->resetAccountPassword(
                $forexAccount->trading_account_id,
                $validated['idempotency_key']
            );
            if (empty($credentials['loginPassword'])) {
                throw new \RuntimeException('The trading platform did not return the reset password.');
            }
        } catch (\Throwable $exception) {
            report($exception);
            return back()->withErrors([
                'account' => __('The trading password could not be reset. Please try again or contact support.'),
            ]);
        }

        $request->session()->flash('trading_credentials', [
            'accountNumber' => $forexAccount->trading_account_number,
            'password' => $credentials['loginPassword'] ?? '',
            'environment' => $forexAccount->trading_environment,
        ]);

        return redirect()->route('user.account-management.show', $forexAccount->id)
            ->with('success', __('Trading password reset. Save the new password now.'));
    }

    public function resetInvestorPassword(Request $request, int $account, TradingPlatformClient $platform)
    {
        $validated = $request->validate([
            'idempotency_key' => ['required', 'string', 'min:16', 'max:128'],
        ]);
        $forexAccount = ForexAccount::where('id', $account)
            ->where('user_id', auth()->id())
            ->whereNotNull('trading_account_id')
            ->firstOrFail();

        try {
            $credentials = $platform->resetInvestorPassword(
                $forexAccount->trading_account_id,
                $validated['idempotency_key']
            );
            if (empty($credentials['investorPassword'])) {
                throw new \RuntimeException('The trading platform did not return the read-only password.');
            }
        } catch (\Throwable $exception) {
            report($exception);
            return back()->withErrors([
                'account' => __('The read-only password could not be reset. Please try again or contact support.'),
            ]);
        }

        $request->session()->flash('investor_credentials', [
            'accountNumber' => $forexAccount->trading_account_number,
            'password' => $credentials['investorPassword'],
        ]);

        return redirect()->route('user.account-management.show', $forexAccount->id)
            ->with('success', __('Read-only password reset. Save the new password now.'));
    }

    public function resetLegacyTradingPassword(Request $request, int $account, ForexApiService $forexApi)
    {
        return $this->resetLegacyPassword($request, $account, $forexApi, false);
    }

    public function resetLegacyInvestorPassword(Request $request, int $account, ForexApiService $forexApi)
    {
        return $this->resetLegacyPassword($request, $account, $forexApi, true);
    }

    private function resetLegacyPassword(Request $request, int $account, ForexApiService $forexApi, bool $investor)
    {
        $validated = $request->validate([
            'password' => [
                'required',
                'string',
                'min:8',
                'max:20',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[!@#$%&*():{}|<>])[A-Za-z\d!@#$%&*():{}|<>]+$/',
            ],
        ]);
        $forexAccount = $this->ownedAccount($account);
        $schemaAllowsChange = $investor
            ? $forexAccount->schema?->is_update_investor_password
            : $forexAccount->schema?->is_update_trading_password;
        abort_unless(!$forexAccount->trading_account_id && $schemaAllowsChange, 404);

        try {
            $reset = $investor
                ? $forexApi->resetInvestorPassword([
                    'login' => $forexAccount->login,
                    'password' => $validated['password'],
                ])
                : $forexApi->resetMasterPassword([
                    'login' => $forexAccount->login,
                    'password' => $validated['password'],
                ]);
        } catch (\Throwable $exception) {
            report($exception);
            return back()->withErrors([
                'account' => $investor
                    ? __('The read-only password could not be changed. Please try again or contact support.')
                    : __('The trading password could not be changed. Please try again or contact support.'),
            ]);
        }

        if (empty($reset['success'])) {
            return back()->withErrors([
                'account' => $investor
                    ? __('The trading platform did not confirm the read-only password change.')
                    : __('The trading platform did not confirm the trading password change.'),
            ]);
        }

        $request->session()->flash($investor ? 'investor_credentials' : 'trading_credentials', [
            'accountNumber' => $forexAccount->trading_account_number ?: $forexAccount->login,
            'password' => $validated['password'],
        ]);

        return redirect()->route('user.account-management.show', $forexAccount->id)
            ->with('success', $investor ? __('Read-only password changed.') : __('Trading password changed.'));
    }

    private function availableSchemas(User $user)
    {
        $tags = $user->riskProfileTags()->pluck('name')->toArray();
        $query = ForexSchema::active()->traderType()
            ->where(function ($schemaQuery) {
                $schemaQuery->whereNotNull('trading_demo_group_code')
                    ->orWhereNotNull('trading_real_group_code');
            })
            ->where(function ($schemaQuery) use ($user, $tags) {
                $schemaQuery->where('is_global', 1)
                    ->orWhere(function ($matchedSchema) use ($user, $tags) {
                        $matchedSchema->where('account_category_id', '!=', 1)
                            ->relevantForUser($user->country, $tags);
                    });
            });

        $branchId = getUserBranchId($user->id, $user);
        if ($branchId) {
            $query->where(function ($branchQuery) use ($branchId) {
                $branchQuery->whereHas('branches', function ($assignedBranch) use ($branchId) {
                    $assignedBranch->where('branch_id', $branchId);
                })->orWhere('is_global', 1);
            });
        } else {
            $query->where(function ($branchQuery) {
                $branchQuery->whereDoesntHave('branches')->orWhere('is_global', 1);
            });
        }

        return $query->orderBy('priority')->get();
    }
}
