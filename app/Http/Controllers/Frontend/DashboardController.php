<?php

namespace App\Http\Controllers\Frontend;

use App\Enums\ForexAccountStatus;
use App\Enums\TxnType;
use App\Jobs\AgentReferralJob;
use App\Models\Banner;
use App\Models\ForexAccount;
use App\Services\TradingPlatformClient;
use App\Traits\ForexApiTrait;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Support\Facades\App;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use App\Models\BranchCountry;
use App\Models\BranchForm;
use App\Models\BranchFormSubmission;
use App\Services\MT5DatabaseService;

class DashboardController extends Controller
{
    use ForexApiTrait;

    /** Persist a demo balance so every signed-in device renders the same virtual funds. */
    public function setDemoBalance(Request $request, ForexAccount $account): JsonResponse
    {
        abort_unless($account->user_id === $request->user()->id, 404);
        abort_unless(strtolower((string) $account->account_type) === 'demo', 422, __('Only demo accounts can have their balance set manually.'));

        $validated = $request->validate([
            'balance' => ['required', 'numeric', 'min:0', 'max:100000000'],
        ]);

        $balance = round((float) $validated['balance'], 2);
        $account->forceFill([
            'balance' => $balance,
            'equity' => $balance,
            'free_margin' => $balance,
        ])->save();

        return response()->json([
            'balance' => $balance,
            'equity' => $balance,
            'currency' => strtoupper((string) ($account->currency ?: 'USD')),
        ]);
    }
    public function dashboard(Request $request, TradingPlatformClient $tradingPlatform)
    {
//        dd(getLocation(),'dashboar');
        $user = auth()->user();

//        if(!$user->ref_id) {
//            AgentReferralJob::dispatch($user);
//        }

        $transactions = Transaction::where('user_id', $user->id)
            ->where('status', '!=', \App\Enums\TxnStatus::None); // Exclude none status

        $recentTransactions = $transactions->where('type', '!=', TxnType::IbBonus)->latest()->take(3)->get();

        $referral = $user->getReferrals()->first();

        $dataCount = [
            'total_transaction' => $transactions->count(),
            'total_deposit' => $user->totalDeposit(),
            'total_withdraw' => $user->totalWithdraw(),
            'total_referral_profit' => $user->totalReferralProfit(),
            'deposit_bonus' => $user->totalDepositBonus(),
            'total_referral' => $referral ? $referral->relationships()->count() : 0,
            'rank_achieved' => $user->rankAchieved(),
            'total_ticket' => $user->ticket->count(),
            'profit_last_7_days' => $user->totalProfit(7),
            'total_forex_balance' => mt5_total_balance($user->id),
            'total_forex_equity' => mt5_total_equity($user->id),
        ];
        $referral = $user->getReferrals()->first();
        $realForexAccountsCount = ForexAccount::realActiveAccount()->traderType()->count();
        $demoForexAccountsCount = ForexAccount::demoActiveAccount()->traderType()->count();
        $realForexAccounts = ForexAccount::realActiveAccount()->traderType()
            ->orderBy('balance','desc')
            ->paginate(3)->withQueryString();
        $demoForexAccounts = ForexAccount::demoActiveAccount()->traderType()
            ->orderBy('balance','desc')
            ->paginate(3)->withQueryString();
        $getReferral = $user->getReferrals()->first();
        $qrCode = $getReferral ? QrCode::size(300)->generate($getReferral->link) : null;
        $banners = Banner::where('status', 1)->get();

        $legacyDashboardAccounts = ForexAccount::with('schema')
            ->where('user_id', $user->id)
            ->where('trader_type', setting('active_trader_type', 'features'))
            ->whereNull('trading_account_id')
            ->where('status', ForexAccountStatus::Ongoing)
            ->whereIn('account_type', ['real', 'demo'])
            ->get();
        $legacyMt5Logins = $legacyDashboardAccounts
            ->filter(function (ForexAccount $account) {
                return $account->account_type === 'real'
                    && $account->trader_type === \App\Enums\TraderType::MT5
                    && ctype_digit((string) $account->login);
            })
            ->pluck('login')
            ->all();
        $legacyMt5Metrics = app(MT5DatabaseService::class)->getAccountMetrics($legacyMt5Logins);
        $terminalDashboardAccounts = ForexAccount::with('schema')
            ->where('user_id', $user->id)
            ->whereNotNull('trading_account_id')
            ->whereNotNull('trading_account_number')
            ->where('status', ForexAccountStatus::Ongoing)
            ->get();

        $terminalMetrics = collect();
        $terminalDataWarning = null;
        if ($terminalDashboardAccounts->isNotEmpty()) {
            if (empty($user->crm_customer_ref)) {
                $terminalDataWarning = __('Terminal account details could not be refreshed because the customer profile is not linked.');
            } else {
                try {
                    $terminalMetrics = collect($tradingPlatform->listCustomerAccounts((string) $user->crm_customer_ref))
                        ->keyBy(function ($account) {
                            return (string) ($account['id'] ?? '');
                        });
                } catch (\Throwable $exception) {
                    report($exception);
                    $terminalDataWarning = __('Terminal account details could not be refreshed. Showing the last recorded values.');
                }
            }
        }

        $dashboardAccounts = $legacyDashboardAccounts
            ->concat($terminalDashboardAccounts)
            ->sortByDesc(function (ForexAccount $account) {
                return (string) $account->getRawOriginal('created_at');
            })
            ->values()
            ->map(function (ForexAccount $account) use ($terminalMetrics, $legacyMt5Metrics, $user) {
                $isTerminalAccount = !empty($account->trading_account_id);
                $liveAccount = $isTerminalAccount
                    ? $terminalMetrics->get((string) $account->trading_account_id)
                    : null;
                $liveLegacyAccount = !$isTerminalAccount
                    ? ($legacyMt5Metrics[(string) $account->login] ?? null)
                    : null;
                $metricSource = is_array($liveAccount) ? $liveAccount : $liveLegacyAccount;
                $hasLiveMetrics = is_array($metricSource)
                    && is_numeric($metricSource['balance'] ?? $metricSource['Balance'] ?? null)
                    && is_numeric($metricSource['equity'] ?? $metricSource['Equity'] ?? null);
                $requiresLiveMetrics = $isTerminalAccount
                    || ($account->account_type === 'real' && $account->trader_type === \App\Enums\TraderType::MT5);
                $accountType = $account->schema?->title ?: $account->account_name ?: __('Trading account');
                $accountNumber = $account->trading_account_number ?: $account->login;
                $environment = strtoupper((string) ($liveAccount['environment'] ?? $account->trading_environment ?? $account->account_type));
                $platform = $isTerminalAccount ? 'MT5' : (strtoupper((string) $account->trading_platform) ?: 'MT5');
                // Demo balances are customer-controlled portal data. Do not overwrite them
                // with an older terminal snapshot when rendering another device.
                $isDemo = $environment === 'DEMO';
                $balance = $isDemo
                    ? $account->balance
                    : ($metricSource['balance'] ?? $metricSource['Balance'] ?? ($requiresLiveMetrics ? null : $account->balance));
                $equity = $isDemo
                    ? ($account->equity ?? $account->balance)
                    : ($metricSource['equity'] ?? $metricSource['Equity'] ?? ($requiresLiveMetrics ? null : ($account->equity ?? $account->balance)));
                // A demo account must always open with a usable virtual balance, even if its
                // provisioner has not sent its first MT5 snapshot yet.
                if ($environment === 'DEMO' && !is_numeric($balance)) {
                    $balance = 1000;
                }
                if ($environment === 'DEMO' && !is_numeric($equity)) {
                    $equity = $balance;
                }
                $freeMargin = $liveAccount['freeMargin'] ?? $account->free_margin;
                $currency = strtoupper((string) ($liveAccount['currency'] ?? $account->currency));
                $margin = $liveAccount['margin'] ?? null;
                $unrealizedPnl = $liveAccount['unrealizedPnl']
                    ?? $liveAccount['UnrealizedPnl']
                    ?? $liveAccount['unrealized_pnl']
                    ?? (is_numeric($equity) && is_numeric($balance) ? (float) $equity - (float) $balance : null);
                $marginLevel = $liveAccount['marginLevel']
                    ?? (is_numeric($margin) && (float) $margin > 0 && is_numeric($equity)
                        ? round(((float) $equity / (float) $margin) * 100, 2).'%' : null);

                return [
                    'id' => ($isTerminalAccount ? 'terminal-' : 'crm-').$account->id,
                    'name' => $accountType,
                    'number' => $accountNumber,
                    'selector_label' => $accountType.($accountNumber ? ' #'.$accountNumber : ''),
                    'environment' => $environment,
                    'environment_label' => $environment === 'REAL' ? __('Real') : __('Demo'),
                    'platform' => $platform,
                    'platform_label' => trim($platform.' '.$accountType),
                    'flag' => $this->currencyFlag($currency),
                    'source' => $isTerminalAccount ? 'terminal' : ($requiresLiveMetrics ? 'mt5' : 'crm'),
                    'currency' => $currency,
                    'balance' => $balance,
                    'equity' => $equity,
                    'credit' => $account->credit,
                    'free_margin' => $freeMargin,
                    'leverage' => $liveAccount['leverage'] ?? $account->leverage,
                    'unrealized_pnl' => $unrealizedPnl,
                    'margin' => $margin,
                    'margin_level' => $marginLevel,
                    'metrics_fresh' => !$requiresLiveMetrics || $hasLiveMetrics,
                    'manage_url' => route('user.account-management.show', $account->id),
                ];
            })
            ->all();

        if (collect($dashboardAccounts)->contains(function ($account) {
            return in_array($account['source'], ['terminal', 'mt5'], true) && !$account['metrics_fresh'];
        })) {
            $terminalDataWarning = __('Some trading account details could not be refreshed. Please try again shortly.');
        }

        $terminalUrl = rtrim((string) env('TRADING_TERMINAL_URL'), '/');
        // Determine if we should prompt branch form modal: only when user has no branch assigned and country maps to an active form
        $branchFormToPrompt = null;
        $promptBranchId = null;
        $existingSubmission = null;
        $userBranchId = getUserBranchId($user->id, $user);
        if (empty($userBranchId) && !empty($user->country)) {
            $code = strtoupper((string) getCountryCode($user->country));
            if (!empty($code)) {
                $bc = BranchCountry::where('country_code', $code)->first();
                if ($bc) {
                    $form = BranchForm::where('branch_id', $bc->branch_id)->where('status', 1)->first();
                    if ($form) {
                        $existingSubmission = BranchFormSubmission::where('user_id', $user->id)->where('branch_id', $bc->branch_id)->first();
                        if (!$existingSubmission || $existingSubmission->status === 'rejected') {
                            $branchFormToPrompt = $form;
                            $promptBranchId = $bc->branch_id;
                        }
                    }
                }
            }
        }

        return view('customer_portal.user.dashboard', compact(
            'dataCount',
            'recentTransactions',
            'referral',
            'realForexAccounts',
            'demoForexAccounts',
            'realForexAccountsCount',
            'demoForexAccountsCount',
            'qrCode',
            'banners',
            'branchFormToPrompt',
            'promptBranchId',
            'existingSubmission',
            'dashboardAccounts',
            'terminalDataWarning',
            'terminalUrl'
        ));
    }

    /** Use the account denomination, not customer residence, for the account flag. */
    private function currencyFlag(string $currency): string
    {
        $currencyCountries = [
            'USD' => 'US', 'EUR' => 'EU', 'GBP' => 'GB', 'JPY' => 'JP', 'CHF' => 'CH',
            'CAD' => 'CA', 'AUD' => 'AU', 'NZD' => 'NZ', 'CNY' => 'CN', 'HKD' => 'HK',
            'AED' => 'AE', 'ZAR' => 'ZA', 'SGD' => 'SG', 'SEK' => 'SE', 'NOK' => 'NO',
            'DKK' => 'DK', 'PLN' => 'PL', 'TRY' => 'TR',
        ];
        $countryCode = $currencyCountries[$currency] ?? null;
        if (!$countryCode) {
            return '';
        }

        return strtolower($countryCode);
    }
}
