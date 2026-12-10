@extends('customer_portal.layouts.user')

@section('title', __('Manage'))
@section('body_class', 'cp-manage-body')

@push('styles')
    <link rel="stylesheet" href="{{ asset('customer-portal/account-management.css') }}">
@endpush

@section('content')
    @php
        $accountNumber = $account->trading_account_number ?: $account->login;
        $environment = strtoupper((string) ($terminalAccount['environment'] ?? $account->trading_environment ?? $account->account_type));
        $accountName = $account->schema?->title ?: $account->account_name ?: __('Standard');
        $platformLabel = 'MT5 '.($account->schema->title ?? __('Standard'));
        $currency = $terminalAccount['currency'] ?? $account->currency;
        $formatAmount = function ($value) use ($currency) {
            if ($value === null || $value === '') {
                return '—';
            }

            $amount = number_format((float) $value, 2);
            $symbol = ['USD' => '$', 'EUR' => '€', 'GBP' => '£'][$currency] ?? null;

            return $symbol ? $symbol.$amount : trim($currency.' '.$amount);
        };
        $balance = $terminalAccount['balance'] ?? $account->balance;
        $equity = $terminalAccount['equity'] ?? $account->equity;
        $margin = $terminalAccount['margin'] ?? null;
        $freeMargin = $terminalAccount['freeMargin'] ?? $account->free_margin;
        $credit = $account->credit;
        $leverage = $terminalAccount['leverage'] ?? $account->leverage;
        $pendingLeverage = $account->leverageUpdates()->where('status', 0)->latest('id')->first();
        $flagClass = $accountFlag ? 'cp-flag-'.$accountFlag : 'cp-flag-default';
    @endphp

    <div class="cp-manage-page">
        <header class="cp-manage-header">
            <h1>{{ __('Manage') }}</h1>
            <a class="cp-manage-close" href="{{ route('user.dashboard') }}" aria-label="{{ __('Close') }}">×</a>
        </header>

        @if(session('success'))
            <div class="cp-manage-notice cp-manage-notice-success" role="status">{{ session('success') }}</div>
        @endif
        @if($terminalWarning)
            <div class="cp-manage-notice" role="status">{{ $terminalWarning }}</div>
        @endif
        @if($errors->any())
            <div class="cp-manage-notice cp-manage-notice-error" role="alert">{{ $errors->first() }}</div>
        @endif

        @if(session('trading_credentials'))
            <div class="cp-manage-credential" role="status">
                <strong>{{ __('New MetaTrader password') }}</strong>
                <code>{{ session('trading_credentials.password') }}</code>
            </div>
        @endif
        @if(session('investor_credentials'))
            <div class="cp-manage-credential" role="status">
                <strong>{{ __('New read-only MetaTrader password') }}</strong>
                <code>{{ session('investor_credentials.password') }}</code>
            </div>
        @endif

        <section class="cp-manage-account">
            @if($accounts->count() > 1)
                <label class="cp-manage-account-select-wrap">
                    <span class="cp-flag {{ $flagClass }}" aria-hidden="true"></span>
                    <select class="cp-manage-account-select" aria-label="{{ __('Select trading account') }}" onchange="if (this.value) window.location.href = this.value">
                        @foreach($accounts as $selectableAccount)
                            @php
                                $selectableNumber = $selectableAccount->trading_account_number ?: $selectableAccount->login;
                                $selectableName = $selectableAccount->schema->title ?? $selectableAccount->account_name ?? __('Standard');
                            @endphp
                            <option value="{{ route('user.account-management.show', $selectableAccount->id) }}" @selected($selectableAccount->id === $account->id)>
                                {{ $selectableName }} #{{ $selectableNumber }}
                            </option>
                        @endforeach
                    </select>
                    <span class="cp-manage-select-chevron" aria-hidden="true">⌄</span>
                </label>
            @else
                <div class="cp-manage-account-select-wrap">
                    <span class="cp-flag {{ $flagClass }}" aria-hidden="true"></span>
                    <span class="cp-manage-account-select-static">{{ $accountName }} #{{ $accountNumber }}</span>
                    <span class="cp-manage-select-chevron" aria-hidden="true">⌄</span>
                </div>
            @endif

            <div class="cp-manage-account-tags">
                <span class="cp-manage-tag cp-manage-real">{{ $environment === 'REAL' ? __('Real') : __('Demo') }}</span>
                <span class="cp-manage-tag">{{ $platformLabel }}</span>
            </div>

            <h2 class="cp-manage-account-name">{{ $accountName }}</h2>
            <button type="button" class="cp-manage-login-number" data-copy-account="{{ $accountNumber }}" aria-label="{{ __('Copy account number') }}">
                #{{ $accountNumber }} <span aria-hidden="true">▢</span>
            </button>

            <dl class="cp-manage-metrics">
                <div><dt>{{ __('Equity') }}</dt><dd>{{ $formatAmount($equity) }}</dd></div>
                <div><dt>{{ __('Unrealized P/L') }}</dt><dd>{{ $formatAmount(is_numeric($equity) && is_numeric($balance) ? (float) $equity - (float) $balance : null) }}</dd></div>
                <div><dt>{{ __('Balance') }}</dt><dd>{{ $formatAmount($balance) }}</dd></div>
                <div><dt>{{ __('Margin') }}</dt><dd>{{ $formatAmount($margin) }}</dd></div>
                <div><dt>{{ __('Free Margin') }}</dt><dd>{{ $formatAmount($freeMargin) }}</dd></div>
                <div><dt>{{ __('Margin Level') }}</dt><dd>—</dd></div>
                <div><dt>{{ __('Credit') }}</dt><dd>{{ $formatAmount($credit) }}</dd></div>
                <div><dt>{{ __('Leverage') }}</dt><dd>{{ $leverage }}:1</dd></div>
            </dl>
        </section>

        <nav class="cp-manage-money-actions" aria-label="{{ __('Account transactions') }}">
            <a href="{{ route('user.deposit.methods') }}">
                <span class="cp-manage-money-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V5m-6 6 6-6 6 6"/></svg></span>
                <span>{{ __('Deposit') }}</span>
            </a>
            <a href="{{ route('user.withdraw.view') }}">
                <span class="cp-manage-money-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14m6-6-6 6-6-6"/></svg></span>
                <span>{{ __('Withdraw') }}</span>
            </a>
            <a href="{{ $account->trading_account_id ? route('user.account-management.transfer', $account->id) : route('user.send-money.internal-view') }}">
                <span class="cp-manage-money-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 8h15m-4-4 4 4-4 4M20 16H5m4-4-4 4 4 4"/></svg></span>
                <span>{{ __('Transfer') }}</span>
            </a>
        </nav>

        <nav class="cp-manage-options" aria-label="{{ __('Manage trading account') }}">
            <button class="cp-manage-option" type="button" data-open-manage-panel="login-details">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="m7 15 3-3 2 2 4-5m-9 8h10"/></svg>
                <span>{{ __('MetaTrader Login Details') }}</span><span class="cp-manage-option-chevron">›</span>
            </button>

            <button class="cp-manage-option" type="button" data-open-manage-panel="trading-password">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 1 1 8 0v3"/></svg>
                <span>{{ __('Change MetaTrader Password') }}</span><span class="cp-manage-option-chevron">›</span>
            </button>

            <button class="cp-manage-option" type="button" data-open-manage-panel="leverage">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m8 4-5 9h10L8 4Zm0 0v16m-5-3 5 3 5-3m8-13-5 9h10l-5-9Zm0 0v16m-5-3 5 3 5-3"/></svg>
                <span>{{ __('Change Leverage') }}</span>
                <span class="cp-manage-current-leverage">{{ $pendingLeverage ? __('Pending') : $leverage.':1' }}</span>
                <span class="cp-manage-option-chevron">›</span>
            </button>

            <button class="cp-manage-option" type="button" data-open-manage-panel="account-name">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10" cy="7" r="4"/><path d="M3 21v-2a7 7 0 0 1 11-5.7M16 19l5-5 2 2-5 5-3 1 1-3Z"/></svg>
                <span>{{ __('Change Account Name') }}</span><span class="cp-manage-option-chevron">›</span>
            </button>

            <button class="cp-manage-option" type="button" data-open-manage-panel="read-only-password">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 8V5a1 1 0 0 1 1-1h3m8 0h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3m-8 0H5a1 1 0 0 1-1-1v-3M8 12h8"/></svg>
                <span>{{ __('Set Read-Only MetaTrader Password') }}</span><span class="cp-manage-option-chevron">›</span>
            </button>

            <a class="cp-manage-option" href="{{ route('user.history.transactions', ['forex_account' => $account->login]) }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8m0-5v5h5m4-1v5l3 2"/></svg>
                <span>{{ __('View Transaction History') }}</span><span class="cp-manage-option-chevron">›</span>
            </a>
        </nav>

        <button class="cp-manage-close-account" type="button" data-open-manage-panel="close-account">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m9 9 6 6m0-6-6 6"/></svg>
            <span>{{ __('Close MetaTrader Account') }}</span><span class="cp-manage-option-chevron">›</span>
        </button>

        <a class="cp-manage-add-account" href="{{ route('user.trading-accounts.index') }}" aria-label="{{ __('Open new account') }}">+</a>
    </div>

    <div class="cp-manage-panel-backdrop" id="manage-panel-backdrop" hidden>
        <section class="cp-manage-panel" role="dialog" aria-modal="true" aria-labelledby="manage-panel-title">
            <header class="cp-manage-panel-header">
                <h2 id="manage-panel-title"></h2>
                <button type="button" class="cp-manage-panel-close" data-close-manage-panel aria-label="{{ __('Close') }}">×</button>
            </header>

            <div class="cp-manage-panel-content" data-manage-panel-content="login-details" hidden>
                <dl class="cp-manage-login-details">
                    <div><dt>{{ __('MetaTrader Login') }}</dt><dd>{{ $accountNumber ?: '—' }}</dd></div>
                    <div><dt>{{ __('Platform') }}</dt><dd>{{ $platformLabel }}</dd></div>
                    <div><dt>{{ __('Server') }}</dt><dd>{{ $account->server ?: __('Orfinex MT5') }}</dd></div>
                    <div><dt>{{ __('Account type') }}</dt><dd>{{ $environment === 'REAL' ? __('Real') : __('Demo') }}</dd></div>
                </dl>
                <button type="button" class="cp-manage-panel-button" data-copy-account="{{ $accountNumber }}">{{ __('Copy Login') }}</button>
            </div>

            <div class="cp-manage-panel-content" data-manage-panel-content="trading-password" hidden>
                @if($account->trading_account_id)
                    <p>{{ __('A new trading password will replace your current password.') }}</p>
                    <form method="post" action="{{ route('user.trading-accounts.reset-password', $account->id) }}">
                        @csrf
                        <input type="hidden" name="idempotency_key" value="{{ $terminalPasswordResetKey }}">
                        <button class="cp-manage-panel-button" type="submit">{{ __('Change MetaTrader Password') }}</button>
                    </form>
                @elseif($account->schema && $account->schema->is_update_trading_password)
                    <form method="post" action="{{ route('user.account-management.legacy-password-reset', $account->id) }}">
                        @csrf
                        <label for="legacy-main-password">{{ __('New MetaTrader password') }}</label>
                        <input id="legacy-main-password" name="password" type="password" minlength="8" maxlength="20" required autocomplete="new-password">
                        <button class="cp-manage-panel-button" type="submit">{{ __('Change MetaTrader Password') }}</button>
                    </form>
                @else
                    <p>{{ __('Password changes are unavailable for this account.') }}</p>
                @endif
            </div>

            <div class="cp-manage-panel-content" data-manage-panel-content="leverage" hidden>
                @if($pendingLeverage)
                    <p>{{ __('Your leverage change request is awaiting review.') }}</p>
                @elseif(count($leverageOptions))
                    <form method="post" action="{{ route('user.account-management.leverage', $account->id) }}">
                        @csrf
                        <label for="manage-leverage">{{ __('Select leverage') }}</label>
                        <select id="manage-leverage" name="leverage" required>
                            @foreach($leverageOptions as $option)
                                <option value="{{ $option }}" @selected((string) $leverage === (string) $option)>{{ $option }}:1</option>
                            @endforeach
                        </select>
                        <button class="cp-manage-panel-button" type="submit">{{ __('Change Leverage') }}</button>
                    </form>
                @else
                    <p>{{ __('Leverage options are unavailable for this account.') }}</p>
                @endif
            </div>

            <div class="cp-manage-panel-content" data-manage-panel-content="account-name" hidden>
                <form method="post" action="{{ route('user.account-management.rename', $account->id) }}">
                    @csrf
                    <label for="manage-account-name">{{ __('Account Name') }}</label>
                    <input id="manage-account-name" name="account_name" type="text" maxlength="80" required value="{{ $accountName }}">
                    <button class="cp-manage-panel-button" type="submit">{{ __('Save Account Name') }}</button>
                </form>
            </div>

            <div class="cp-manage-panel-content" data-manage-panel-content="read-only-password" hidden>
                @if($account->trading_account_id)
                    <p>{{ __('The read-only password can view the account but cannot place trades.') }}</p>
                    <form method="post" action="{{ route('user.account-management.investor-password-reset', $account->id) }}">
                        @csrf
                            <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                            <p>{{ __('A new read-only password will be generated. It allows account viewing only.') }}</p>
                        <button class="cp-manage-panel-button" type="submit">{{ __('Set Read-Only MetaTrader Password') }}</button>
                    </form>
                @elseif($account->schema && $account->schema->is_update_investor_password)
                    <form method="post" action="{{ route('user.account-management.legacy-investor-password-reset', $account->id) }}">
                        @csrf
                        <label for="legacy-investor-password">{{ __('New read-only MetaTrader password') }}</label>
                        <input id="legacy-investor-password" name="password" type="password" minlength="8" maxlength="20" required autocomplete="new-password">
                        <button class="cp-manage-panel-button" type="submit">{{ __('Set Read-Only MetaTrader Password') }}</button>
                    </form>
                @else
                    <p>{{ __('Read-only passwords are unavailable for this account.') }}</p>
                @endif
            </div>

            <div class="cp-manage-panel-content" data-manage-panel-content="close-account" hidden>
                @if($closureRequest && $closureRequest->status === 'pending')
                    <p>{{ __('Your closure request is being reviewed. Your account remains open until the review is complete.') }}</p>
                    <span class="cp-manage-pending">{{ __('Request pending') }}</span>
                @else
                    <p>{{ __('Submit a request to close this MetaTrader account. Your account remains open until the request is reviewed.') }}</p>
                    <form method="post" action="{{ route('user.account-management.close-request', $account->id) }}">
                        @csrf
                        <label for="close-account-reason">{{ __('Reason (optional)') }}</label>
                        <textarea id="close-account-reason" name="reason" rows="3" maxlength="500"></textarea>
                        <label class="cp-manage-confirm">
                            <input type="checkbox" name="confirm_closure" value="1" required>
                            <span>{{ __('I confirm that I am requesting account closure.') }}</span>
                        </label>
                        <button class="cp-manage-panel-button cp-manage-panel-danger" type="submit">{{ __('Submit Closure Request') }}</button>
                    </form>
                @endif
            </div>
        </section>
    </div>

    @push('scripts')
        <script>
            (function () {
                const backdrop = document.getElementById('manage-panel-backdrop');
                const title = document.getElementById('manage-panel-title');
                const labels = {
                    'login-details': @json(__('MetaTrader Login Details')),
                    'trading-password': @json(__('Change MetaTrader Password')),
                    'leverage': @json(__('Change Leverage')),
                    'account-name': @json(__('Change Account Name')),
                    'read-only-password': @json(__('Set Read-Only MetaTrader Password')),
                    'close-account': @json(__('Close MetaTrader Account'))
                };

                function closePanel() {
                    backdrop.hidden = true;
                    document.body.classList.remove('cp-lock-scroll');
                }

                document.querySelectorAll('[data-open-manage-panel]').forEach(function (button) {
                    button.addEventListener('click', function () {
                        const panelName = button.dataset.openManagePanel;
                        title.textContent = labels[panelName];
                        backdrop.querySelectorAll('[data-manage-panel-content]').forEach(function (panel) {
                            panel.hidden = panel.dataset.managePanelContent !== panelName;
                        });
                        backdrop.hidden = false;
                        document.body.classList.add('cp-lock-scroll');
                    });
                });

                backdrop.querySelectorAll('[data-close-manage-panel]').forEach(function (button) {
                    button.addEventListener('click', closePanel);
                });
                backdrop.addEventListener('click', function (event) {
                    if (event.target === backdrop) closePanel();
                });
                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape' && !backdrop.hidden) closePanel();
                });
                document.querySelectorAll('[data-copy-account]').forEach(function (button) {
                    button.addEventListener('click', async function () {
                        try {
                            await navigator.clipboard.writeText(button.dataset.copyAccount);
                            button.classList.add('is-copied');
                            window.setTimeout(function () { button.classList.remove('is-copied'); }, 1200);
                        } catch (error) {
                            window.prompt(@json(__('Copy account number')), button.dataset.copyAccount);
                        }
                    });
                });
            })();
        </script>
    @endpush
@endsection
