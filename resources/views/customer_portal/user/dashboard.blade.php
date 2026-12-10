@extends('customer_portal.layouts.user')

@section('title', __('Home'))
@section('page_title', __('Home'))

@section('header_account')
    <div class="cp-heading">
        <h1>{{ __('Home') }}</h1>
    </div>
@endsection

@section('content')
    @php
        $selectedAccount = $dashboardAccounts[0] ?? null;
        $createAccountUrl = route('user.trading-accounts.index');
        $formatAmount = function ($amount, $currency) {
            if ($amount === null || $amount === '') {
                return '—';
            }

            return trim((string) $currency.' '.number_format((float) $amount, 2));
        };
    @endphp

    @if($terminalDataWarning)
        <div class="cp-alert" role="status">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 2.7 20h18.6L12 3Zm0 6v5m0 3h.01"/></svg>
            <span>{{ $terminalDataWarning }}</span>
        </div>
    @endif

    <div class="cp-dashboard">
        @if($selectedAccount)
            <section class="cp-account-card {{ $selectedAccount['environment'] === 'DEMO' ? 'is-demo-account' : '' }}" id="selected-account-card" data-environment="{{ $selectedAccount['environment'] }}" data-account-number="{{ $selectedAccount['number'] }}" aria-label="{{ __('Selected trading account') }}">
                <div class="cp-account-card-glow" aria-hidden="true"></div>
                <div class="cp-account-topline">
                    <button class="cp-account-selector" id="open-account-sheet" type="button" aria-haspopup="dialog" aria-expanded="false" aria-controls="account-sheet">
                        <span class="cp-account-badge cp-account-flag {{ $selectedAccount['flag'] ? 'cp-flag-'.$selectedAccount['flag'] : 'cp-flag-default' }}" id="selected-account-flag" aria-hidden="true"></span>
                        <strong id="selected-account-name">{{ $selectedAccount['selector_label'] }}</strong>
                        <svg class="cp-account-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5"/></svg>
                    </button>
                    <a class="cp-add-account" href="{{ $createAccountUrl }}" aria-label="{{ __('Create new account') }}" title="{{ __('Create new account') }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    </a>
                </div>

                <div class="cp-account-summary">
                    <div class="cp-account-tags">
                        <span class="cp-tag cp-tag-environment" id="selected-account-environment">{{ $selectedAccount['environment_label'] }}</span>
                        <span class="cp-tag cp-tag-platform" id="selected-account-platform">{{ $selectedAccount['platform_label'] }}</span>
                    </div>
                    <div class="cp-balance-value-row">
                        <strong
                            class="cp-account-balance js-money"
                            id="selected-account-balance"
                            data-money-value="{{ $selectedAccount['equity'] }}"
                            data-money-currency="{{ $selectedAccount['currency'] }}"
                        >{{ $formatAmount($selectedAccount['equity'], $selectedAccount['currency']) }}</strong>
                        <button class="cp-balance-visibility" id="toggle-balance" type="button" aria-label="{{ __('Hide balance') }}" aria-pressed="false">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                    <span class="cp-floating-pnl" id="selected-account-pnl-pill">
                        <strong
                            class="js-money"
                            id="selected-account-pnl"
                            data-money-value="{{ $selectedAccount['unrealized_pnl'] }}"
                            data-money-currency="{{ $selectedAccount['currency'] }}"
                        >{{ $formatAmount($selectedAccount['unrealized_pnl'], $selectedAccount['currency']) }}</strong>
                    </span>
                </div>

                <div class="cp-account-actions">
                    <a class="cp-action-button cp-action-light" id="manage-account-link" href="{{ $selectedAccount['manage_url'] }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h9m4 0h3M4 17h3m4 0h9M13 4v6M7 14v6"/></svg>
                        {{ __('Manage') }}
                    </a>
                    <a class="cp-action-button cp-action-light" id="account-funding-action" href="{{ $selectedAccount['environment'] === 'DEMO' ? '#set-demo-balance' : route('user.deposit.methods') }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V5m-6 6 6-6 6 6"/></svg>
                        <span id="account-funding-label">{{ $selectedAccount['environment'] === 'DEMO' ? __('Set Balance') : __('Deposit') }}</span>
                    </a>
                </div>
            </section>
        @else
            <section class="cp-account-card" aria-label="{{ __('Trading account') }}">
                <div class="cp-account-card-glow" aria-hidden="true"></div>
                <div class="cp-empty-account">
                    <p>{{ __("You don't have a trading account yet.") }}</p>
                    <a class="cp-action-button cp-action-light" href="{{ $createAccountUrl }}">{{ __('Create New Account') }}</a>
                </div>
            </section>
        @endif

        @if($selectedAccount)
            <section class="cp-account-details" aria-label="{{ __('Account details') }}">
                <h2>{{ __('Account details') }}</h2>
                <div class="cp-detail-grid">
                    <div class="cp-detail-item">
                        <span>{{ __('Unrealized P/L') }}</span>
                        <strong class="js-money" id="detail-unrealized-pl" data-money-value="{{ $selectedAccount['unrealized_pnl'] }}" data-money-currency="{{ $selectedAccount['currency'] }}">{{ $formatAmount($selectedAccount['unrealized_pnl'], $selectedAccount['currency']) }}</strong>
                    </div>
                    <div class="cp-detail-item">
                        <span>{{ __('Balance') }}</span>
                        <strong class="js-money" id="detail-balance" data-money-value="{{ $selectedAccount['balance'] }}" data-money-currency="{{ $selectedAccount['currency'] }}">{{ $formatAmount($selectedAccount['balance'], $selectedAccount['currency']) }}</strong>
                    </div>
                    <div class="cp-detail-item">
                        <span>{{ __('Margin') }}</span>
                        <strong class="js-money" id="detail-margin" data-money-value="{{ $selectedAccount['margin'] }}" data-money-currency="{{ $selectedAccount['currency'] }}">{{ $formatAmount($selectedAccount['margin'], $selectedAccount['currency']) }}</strong>
                    </div>
                    <div class="cp-detail-item">
                        <span>{{ __('Free Margin') }}</span>
                        <strong class="js-money" id="detail-free-margin" data-money-value="{{ $selectedAccount['free_margin'] }}" data-money-currency="{{ $selectedAccount['currency'] }}">{{ $formatAmount($selectedAccount['free_margin'], $selectedAccount['currency']) }}</strong>
                    </div>
                    <div class="cp-detail-item">
                        <span>{{ __('Margin Level') }}</span>
                        <strong id="detail-margin-level">{{ $selectedAccount['margin_level'] ?: '—' }}</strong>
                    </div>
                    <div class="cp-detail-item">
                        <span>{{ __('Credit') }}</span>
                        <strong class="js-money" id="detail-credit" data-money-value="{{ $selectedAccount['credit'] }}" data-money-currency="{{ $selectedAccount['currency'] }}">{{ $formatAmount($selectedAccount['credit'], $selectedAccount['currency']) }}</strong>
                    </div>
                    <div class="cp-detail-item">
                        <span>{{ __('Leverage') }}</span>
                        <strong id="detail-leverage">{{ $selectedAccount['leverage'] ? $selectedAccount['leverage'].':1' : '—' }}</strong>
                    </div>
                </div>
            </section>
        @endif

        <section class="cp-shortcuts-section" aria-label="{{ __('Shortcuts') }}">
            <div class="cp-shortcut-grid">
                <a class="cp-shortcut" href="{{ route('user.referral') }}">
                    <span class="cp-shortcut-icon cp-icon-purple">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3"/><path d="M3 20v-1a6 6 0 0 1 12 0v1m2-9a3 3 0 1 0 0-6m1 9a5 5 0 0 1 3 5"/></svg>
                        <i class="cp-shortcut-dot" aria-hidden="true"></i>
                    </span>
                    <span>{{ __('Refer a Friend') }}</span>
                </a>
                <a class="cp-shortcut" href="{{ route('user.offers') }}">
                    <span class="cp-shortcut-icon cp-icon-yellow">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="9" width="18" height="12" rx="2"/><path d="M12 9v12M3 13h18m-9-4H8a2 2 0 1 1 2-2c0 2 2 2 2 2Zm0 0h4a2 2 0 1 0-2-2c0 2-2 2-2 2Z"/></svg>
                    </span>
                    <span>{{ __('Bonuses') }}</span>
                </a>
                <span class="cp-shortcut" aria-label="{{ __('Competitions') }}">
                    <span class="cp-shortcut-icon cp-icon-blue">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 21h8m-4-4v4m-5-18h10v5a5 5 0 0 1-10 0V3Zm0 2H4v2a4 4 0 0 0 4 4m8-6h4v2a4 4 0 0 1-4 4"/></svg>
                    </span>
                    <span>{{ __('Competitions') }}</span>
                </span>
                <span class="cp-shortcut" aria-label="{{ __('XM Traders Club') }}">
                    <span class="cp-shortcut-icon cp-icon-green">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 2 8 5-8 15L4 7l8-5Zm-8 5h16M8 7l4 15 4-15M12 2v5"/></svg>
                    </span>
                    <span>{{ __('XM Traders Club') }}</span>
                </span>
            </div>
        </section>

        <section class="cp-promotions-section" aria-label="{{ __('Promotions') }}">
                <div class="cp-promo-scroller">
                    <a class="cp-promo-card cp-xm-competition-promo" href="{{ route('user.offers') }}">
                        <div class="cp-promo-content"><h3>{{ __('XM Competitions') }}</h3><p>{{ __('100 winners each week.') }}<br>{{ __('$25,000 guaranteed prize pool.') }}</p></div>
                        <span class="cp-promo-trophy" aria-hidden="true">🏆</span>
                    </a>
                    <a class="cp-promo-card cp-xm-red-promo" href="{{ route('user.offers') }}" aria-label="{{ __('More promotions') }}"></a>
                </div>
        </section>

        <section class="cp-portfolio-section" id="portfolio">
            <div class="cp-section-heading">
                <div>
                    <h2>{{ __('Portfolio') }}</h2>
                </div>
                <a class="cp-portfolio-more" href="{{ route('user.trades.index') }}" aria-label="{{ __('View portfolio') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
                </a>
            </div>
            @if(count($dashboardAccounts))
                <div class="cp-portfolio-list">
                    @foreach(array_slice($dashboardAccounts, 0, 3) as $account)
                        <button
                            class="cp-portfolio-row js-account-option"
                            type="button"
                            data-account-id="{{ $account['id'] }}"
                            data-selector-label="{{ $account['selector_label'] }}"
                            data-environment-label="{{ $account['environment_label'] }}"
                            data-platform-label="{{ $account['platform_label'] }}"
                            data-flag="{{ $account['flag'] }}"
                            data-currency="{{ $account['currency'] }}"
                            data-balance="{{ $account['balance'] }}"
                            data-equity="{{ $account['equity'] }}"
                            data-unrealized-pnl="{{ $account['unrealized_pnl'] }}"
                            data-margin="{{ $account['margin'] }}"
                            data-margin-level="{{ $account['margin_level'] }}"
                            data-credit="{{ $account['credit'] }}"
                            data-free-margin="{{ $account['free_margin'] }}"
                            data-leverage="{{ $account['leverage'] }}"
                            data-manage-url="{{ $account['manage_url'] }}"
                            aria-label="{{ __('Select :account', ['account' => $account['selector_label']]) }}"
                        >
                            <span class="cp-portfolio-symbol"><span class="cp-option-flag {{ $account['flag'] ? 'cp-flag-'.$account['flag'] : 'cp-flag-default' }}" aria-hidden="true"></span></span>
                            <span class="cp-portfolio-info">
                                <strong>{{ $account['name'] }}</strong>
                                <small>{{ $account['environment_label'] }} · {{ $account['platform_label'] }}</small>
                            </span>
                            <span class="cp-portfolio-balance">
                                <strong class="js-money" data-money-value="{{ $account['balance'] }}" data-money-currency="{{ $account['currency'] }}">{{ $formatAmount($account['balance'], $account['currency']) }}</strong>
                            </span>
                            <svg class="cp-row-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                        </button>
                    @endforeach
                </div>
            @else
                <div class="cp-portfolio-empty">
                    <p>{{ __('Your portfolio will appear here after you open a trading account.') }}</p>
                    <a href="{{ $createAccountUrl }}">{{ __('Create New Account') }} <span aria-hidden="true">→</span></a>
                </div>
            @endif
            <div class="cp-xm-empty-portfolio">
                <div class="cp-xm-empty-art" aria-hidden="true"><i></i><i></i><i></i></div>
                <p>{{ __('No active trades at the moment. Once you create a trade, it will appear here.') }}</p>
                <a href="{{ rtrim((string) env('TRADING_TERMINAL_URL'), '/') ?: route('user.trades.index') }}">{{ __('Trade Now') }}</a>
            </div>
        </section>

        <section class="cp-xm-club-section">
            <div class="cp-section-heading"><h2>{{ __('XM Traders Club') }}</h2><span>›</span></div>
            <article class="cp-xm-club-card"><div class="cp-xm-coin">XM</div><div><span>{{ __('Balance') }}</span><strong>0.15 <small>XMC</small></strong></div><hr><p>{{ __('Your Status in') }}<b>{{ __('XM Traders Club') }}</b><em>{{ __('Bronze') }}</em></p><div class="cp-xm-medal">★</div></article>
        </section>

        <section class="cp-xm-insights" id="stories">
            <div class="cp-section-heading"><h2>{{ __('Top Stories') }}</h2><a href="#stories">{{ __('See all') }}</a></div>
            @foreach(['Aviation sector faces race to rebuild jet fuel stocks, rethink hedging', 'US trade deficit widens in October as imports surge to record high', 'Microsoft president urges mandatory safety testing for advanced AI'] as $story)
                <article class="cp-xm-story"><div><span class="cp-reuters-mark">◉</span><b>REUTERS</b><small>• &nbsp;08/12/26&nbsp; 16:41</small></div><h3>{{ __($story) }}</h3><span class="cp-xm-ai">♧</span></article>
            @endforeach
            <button class="cp-xm-keep-reading" type="button">{{ __('Keep Reading') }}</button>
        </section>
    </div>

    @if(count($dashboardAccounts))
        <div class="cp-sheet-overlay" id="account-sheet" hidden aria-hidden="true">
            <button class="cp-sheet-backdrop js-account-sheet-close" type="button" aria-label="{{ __('Close account selector') }}"></button>
            <section class="cp-sheet cp-account-panel" role="dialog" aria-modal="true" aria-labelledby="account-sheet-title">
                <div class="cp-sheet-handle" aria-hidden="true"></div>
                <div class="cp-sheet-heading">
                    <div>
                        <h2 id="account-sheet-title">{{ __('Select Account') }}</h2>
                    </div>
                </div>
                <div class="cp-account-options">
                    @foreach($dashboardAccounts as $account)
                        <button
                            class="cp-account-option js-account-option"
                            type="button"
                            data-account-id="{{ $account['id'] }}"
                            data-selector-label="{{ $account['selector_label'] }}"
                            data-environment-label="{{ $account['environment_label'] }}"
                            data-platform-label="{{ $account['platform_label'] }}"
                            data-flag="{{ $account['flag'] }}"
                            data-currency="{{ $account['currency'] }}"
                            data-balance="{{ $account['balance'] }}"
                            data-equity="{{ $account['equity'] }}"
                            data-unrealized-pnl="{{ $account['unrealized_pnl'] }}"
                            data-margin="{{ $account['margin'] }}"
                            data-margin-level="{{ $account['margin_level'] }}"
                            data-credit="{{ $account['credit'] }}"
                            data-free-margin="{{ $account['free_margin'] }}"
                            data-leverage="{{ $account['leverage'] }}"
                            data-manage-url="{{ $account['manage_url'] }}"
                            aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                        >
                            <span class="cp-option-copy">
                                <strong>{{ $account['selector_label'] }}</strong>
                                <small>{{ $account['environment_label'] }} · {{ $account['platform_label'] }}</small>
                            </span>
                            <span class="cp-option-balance">
                                <strong class="js-money" data-money-value="{{ $account['balance'] }}" data-money-currency="{{ $account['currency'] }}">{{ $formatAmount($account['balance'], $account['currency']) }}</strong>
                                <em class="{{ $account['environment'] === 'DEMO' ? 'is-demo' : 'is-real' }}">{{ $account['environment_label'] }}</em>
                            </span>
                        </button>
                    @endforeach
                </div>
                <button class="cp-create-account-button" id="open-create-account" type="button">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    {{ __('Create New Account') }}
                </button>
            </section>
        </div>

        <div class="cp-xm-fullscreen" id="set-balance-screen" hidden aria-hidden="true">
            <button class="cp-xm-close js-xm-close" type="button" aria-label="{{ __('Close') }}">×</button>
            <section class="cp-xm-fullscreen-content"><h1>{{ __('Set Balance') }}</h1><h2 id="demo-balance-account">{{ __('Standard') }}</h2><p>{{ __('Manually set the desired amount for your Demo account.') }}</p><label class="cp-xm-input"><span>{{ __('Balance (USD)') }}</span><input id="demo-balance-input" type="number" min="0" step="0.01" value="1000" inputmode="decimal"></label></section>
            <button class="cp-xm-primary" id="save-demo-balance" type="button">{{ __('Set Balance') }}</button>
        </div>

        <div class="cp-xm-fullscreen" id="create-account-screen" hidden aria-hidden="true">
            <button class="cp-xm-close js-xm-close" type="button" aria-label="{{ __('Close') }}">×</button>
            <section class="cp-xm-fullscreen-content cp-xm-create-content"><div class="cp-xm-progress"><i></i></div><div class="cp-xm-create-step is-active" data-step="0"><h1>{{ __('Create Trading Account') }}</h1><div class="cp-xm-choice is-selected" data-create-type="REAL"><b>{{ __('Real') }}</b><em>{{ __('Live Trading') }}</em><p>{{ __('Trade with real money and gain full access.') }}</p></div><div class="cp-xm-choice" data-create-type="DEMO"><b>{{ __('Demo') }}</b><em>{{ __('Practice Mode') }}</em><p>{{ __('Practice trading with virtual funds and test your trading strategies.') }}</p></div></div><div class="cp-xm-create-step" data-step="1"><h1>{{ __('Choose how you would like to trade') }}</h1><p>{{ __('XM & MT5 offers a wider range of instruments.') }}</p><button class="cp-xm-option is-selected" type="button">{{ __('XM and MetaTrader 5') }} <em>{{ __('Popular') }}</em></button><button class="cp-xm-option" type="button">{{ __('XM and MetaTrader 4') }}</button></div><div class="cp-xm-create-step" data-step="2"><h1>{{ __('Choose Your Account Type') }}</h1>@foreach(['Standard|1 Lot = 100,000|Spreads as low as 1.6 Pips', 'Micro|1 Lot = 1,000|Spreads as low as 1.6 Pips', 'Ultra Low Standard|1 Lot = 100,000|Spreads as low as 0.8 Pips'] as $index => $item) @php([$type, $lot, $spread] = explode('|', $item)) <button class="cp-xm-account-type {{ $index === 0 ? 'is-selected' : '' }}" type="button"><b>{{ __($type) }}</b><small>{{ __($lot) }}</small><span>✓ {{ __('Multiple base currency options') }}<br>✓ {{ __($spread) }}<br>✓ {{ __('No commission') }}<br>✓ {{ __('Min. trade vol. 0.01 Lots') }}</span></button>@endforeach</div><div class="cp-xm-create-step" data-step="3"><h1>{{ __('Customize Your Trading Account') }}</h1><label class="cp-xm-input"><span>{{ __('Leverage') }}</span><strong>400:1⌄</strong></label><label class="cp-xm-input"><span>{{ __('Base Currency') }}</span><strong>USD⌄</strong></label><label class="cp-xm-input"><span>{{ __('Account Name') }}</span><input value="Standard"></label><p class="cp-xm-terms">{{ __('Have a Partner Code?') }} <a>{{ __('Enter here') }}</a><br><br>□ {{ __('I declare that I have carefully read and fully understood the entire text of the Terms and Conditions, Order Execution Policy, Risk Disclosure, Conflicts of Interest Policy, Refer A Friend Program, Bonus Program Terms and Conditions, Privacy Policy, which I fully accept and agree with.') }}</p></div><div class="cp-xm-create-step" data-step="4"><h1>{{ __('Set a Password for Your Trading Account') }}</h1><p>{{ __('Trading account password is only needed for trading via MetaTrader platforms.') }}</p><label class="cp-xm-input"><input type="password" placeholder="{{ __('Trading Account Password') }}"></label></div></section>
            <button class="cp-xm-primary" id="continue-create-account" type="button">{{ __('Continue') }}</button>
        </div>
    @endif

    @if(!empty($branchFormToPrompt))
        @include('customer_portal.user.branch_form_modal')
    @endif
@endsection

@push('scripts')
    @if(count($dashboardAccounts))
        <script>
            (function () {
                const accountSheet = document.getElementById('account-sheet');
                const openAccountSheet = document.getElementById('open-account-sheet');
                const accountOptions = document.querySelectorAll('.js-account-option');
                const closeButtons = document.querySelectorAll('.js-account-sheet-close');
                const balanceToggle = document.getElementById('toggle-balance');
                const selectionKey = 'customer-portal-account-{{ auth()->id() }}';
                const demoBalanceUrl = @json(route('user.accounts.demo-balance', ['account' => '__ACCOUNT__']));
                const showBalanceLabel = @json(__('Show balance'));
                const hideBalanceLabel = @json(__('Hide balance'));
                let balanceHidden = false;

                function effectiveBalance(data) {
                    const value = Number(data.equity);
                    return Number.isFinite(value) ? value : (data.environmentLabel === 'Demo' ? 1000 : 0);
                }

                function money(value, currency) {
                    if (value === '' || value === null || typeof value === 'undefined') return '—';
                    const amount = Number(value);
                    if (!Number.isFinite(amount)) return '—';
                    if (currency) {
                        try {
                            return new Intl.NumberFormat(undefined, {
                                style: 'currency',
                                currency: currency,
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            }).format(amount);
                        } catch (error) {
                            if (!(error instanceof RangeError)) throw error;
                        }
                    }
                    return amount.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                }

                function setText(id, value) {
                    const element = document.getElementById(id);
                    if (element) element.textContent = value === '' || value === null || typeof value === 'undefined' ? '—' : value;
                }

                function formatMoneyElements() {
                    document.querySelectorAll('.js-money[data-money-value]').forEach((element) => {
                        element.textContent = money(element.dataset.moneyValue, element.dataset.moneyCurrency);
                    });
                }

                function closeAccountSheet() {
                    const wasOpen = !accountSheet.hidden;
                    accountSheet.hidden = true;
                    accountSheet.setAttribute('aria-hidden', 'true');
                    if (openAccountSheet) openAccountSheet.setAttribute('aria-expanded', 'false');
                    document.body.classList.remove('cp-lock-scroll');
                    if (openAccountSheet && wasOpen) openAccountSheet.focus();
                }

                function selectAccount(option) {
                    const data = option.dataset;
                    const effective = effectiveBalance(data);
                    const equity = money(effective, data.currency);

                    setText('selected-account-name', data.selectorLabel);
                    setText('selected-account-platform', data.platformLabel);
                    setText('selected-account-environment', data.environmentLabel);
                    const flag = document.getElementById('selected-account-flag');
                    if (flag) flag.className = 'cp-account-badge cp-account-flag ' + (data.flag ? 'cp-flag-' + data.flag : 'cp-flag-default');
                    const card = document.getElementById('selected-account-card');
                    if (card) {
                        card.classList.toggle('is-demo-account', data.environmentLabel === 'Demo');
                        card.dataset.environment = data.environmentLabel === 'Demo' ? 'DEMO' : 'REAL';
                        card.dataset.accountNumber = data.selectorLabel;
                    }
                    const fundingAction = document.getElementById('account-funding-action');
                    const fundingLabel = document.getElementById('account-funding-label');
                    if (fundingAction && fundingLabel) {
                        const isDemo = data.environmentLabel === 'Demo';
                        fundingAction.href = isDemo ? '#set-demo-balance' : @json(route('user.deposit.methods'));
                        fundingLabel.textContent = isDemo ? @json(__('Set Balance')) : @json(__('Deposit'));
                    }
                    setText('selected-account-balance', balanceHidden ? '••••••' : equity);
                    setText('selected-account-pnl', balanceHidden ? '••••' : money(data.unrealizedPnl, data.currency));
                    const pnl = Number(data.unrealizedPnl);
                    const pnlPill = document.getElementById('selected-account-pnl-pill');
                    if (pnlPill) {
                        pnlPill.classList.toggle('is-negative', Number.isFinite(pnl) && pnl < 0);
                        pnlPill.classList.toggle('is-positive', Number.isFinite(pnl) && pnl > 0);
                    }
                    setText('detail-unrealized-pl', money(data.unrealizedPnl, data.currency));
                    setText('detail-balance', money(data.balance, data.currency));
                    setText('detail-margin', money(data.margin, data.currency));
                    setText('detail-free-margin', money(data.freeMargin, data.currency));
                    setText('detail-margin-level', data.marginLevel || '—');
                    setText('detail-credit', money(data.credit, data.currency));
                    setText('detail-leverage', data.leverage ? data.leverage + ':1' : '—');

                    const manageLink = document.getElementById('manage-account-link');
                    if (manageLink) manageLink.href = data.manageUrl;

                    accountOptions.forEach((item) => {
                        item.setAttribute('aria-selected', item.dataset.accountId === data.accountId ? 'true' : 'false');
                    });
                    sessionStorage.setItem(selectionKey, data.accountId.replace(/^(?:crm-|terminal-)/, ''));
                    closeAccountSheet();
                }

                if (openAccountSheet) {
                    openAccountSheet.addEventListener('click', () => {
                        accountSheet.hidden = false;
                        accountSheet.setAttribute('aria-hidden', 'false');
                        openAccountSheet.setAttribute('aria-expanded', 'true');
                        document.body.classList.add('cp-lock-scroll');
                        const selected = accountSheet.querySelector('.cp-account-option[aria-selected="true"]');
                        if (selected) selected.focus();
                    });
                }

                accountOptions.forEach((option) => option.addEventListener('click', () => selectAccount(option)));
                closeButtons.forEach((button) => button.addEventListener('click', closeAccountSheet));
                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape' && accountSheet && !accountSheet.hidden) closeAccountSheet();
                });

                if (balanceToggle) {
                    balanceToggle.addEventListener('click', () => {
                        balanceHidden = !balanceHidden;
                        balanceToggle.setAttribute('aria-pressed', balanceHidden ? 'true' : 'false');
                        balanceToggle.setAttribute('aria-label', balanceHidden ? showBalanceLabel : hideBalanceLabel);
                        const selected = accountSheet.querySelector('.cp-account-option[aria-selected="true"]');
                        if (selected) {
                            setText('selected-account-balance', balanceHidden ? '••••••' : money(selected.dataset.equity, selected.dataset.currency));
                            setText('selected-account-pnl', balanceHidden ? '••••' : money(selected.dataset.unrealizedPnl, selected.dataset.currency));
                        }
                    });
                }

                const setBalanceScreen = document.getElementById('set-balance-screen');
                const createAccountScreen = document.getElementById('create-account-screen');
                const fundingAction = document.getElementById('account-funding-action');
                const demoBalanceInput = document.getElementById('demo-balance-input');
                const demoBalanceAccount = document.getElementById('demo-balance-account');
                function openScreen(screen) { screen.hidden = false; screen.setAttribute('aria-hidden', 'false'); document.body.classList.add('cp-lock-scroll'); }
                function closeScreens() { [setBalanceScreen, createAccountScreen].forEach((screen) => { if (screen) { screen.hidden = true; screen.setAttribute('aria-hidden', 'true'); } }); document.body.classList.remove('cp-lock-scroll'); }
                if (fundingAction) fundingAction.addEventListener('click', (event) => {
                    const selected = accountSheet.querySelector('.cp-account-option[aria-selected="true"]');
                    if (!selected || selected.dataset.environmentLabel !== 'Demo') return;
                    event.preventDefault();
                    if (demoBalanceInput) demoBalanceInput.value = effectiveBalance(selected.dataset);
                    if (demoBalanceAccount) demoBalanceAccount.textContent = selected.dataset.selectorLabel;
                    openScreen(setBalanceScreen);
                });
                document.querySelectorAll('.js-xm-close').forEach((button) => button.addEventListener('click', closeScreens));
                document.getElementById('open-create-account')?.addEventListener('click', () => { closeAccountSheet(); showCreateStep(0); openScreen(createAccountScreen); });
                document.querySelectorAll('.cp-xm-choice').forEach((choice) => choice.addEventListener('click', () => { document.querySelectorAll('.cp-xm-choice').forEach((item) => item.classList.remove('is-selected')); choice.classList.add('is-selected'); }));
                const createButton = document.getElementById('continue-create-account');
                const createSteps = Array.from(document.querySelectorAll('.cp-xm-create-step'));
                let createStep = 0;
                function showCreateStep(step) {
                    createStep = step;
                    createSteps.forEach((item) => item.classList.toggle('is-active', Number(item.dataset.step) === step));
                    const progress = document.querySelector('.cp-xm-progress i');
                    if (progress) progress.style.width = ((step + 1) * 20) + '%';
                    if (createButton) createButton.textContent = step === 4 ? @json(__('Complete')) : @json(__('Continue'));
                }
                document.querySelectorAll('.cp-xm-option, .cp-xm-account-type').forEach((option) => option.addEventListener('click', () => { const group = option.classList.contains('cp-xm-option') ? '.cp-xm-option' : '.cp-xm-account-type'; document.querySelectorAll(group).forEach((item) => item.classList.remove('is-selected')); option.classList.add('is-selected'); }));
                createButton?.addEventListener('click', () => { if (createStep < 4) showCreateStep(createStep + 1); else closeScreens(); });
                document.getElementById('save-demo-balance')?.addEventListener('click', async () => {
                    const selected = accountSheet.querySelector('.cp-account-option[aria-selected="true"]');
                    const amount = Number(demoBalanceInput?.value);
                    if (!selected || !Number.isFinite(amount) || amount < 0) return;
                    const saveButton = document.getElementById('save-demo-balance');
                    if (saveButton) saveButton.disabled = true;
                    try {
                        const accountId = selected.dataset.accountId.replace(/^(?:crm-|terminal-)/, '');
                        const response = await fetch(demoBalanceUrl.replace('__ACCOUNT__', encodeURIComponent(accountId)), {
                            method: 'POST',
                            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                            body: JSON.stringify({ balance: amount })
                        });
                        const body = await response.json();
                        if (!response.ok) throw new Error(body.message || 'Unable to save the demo balance.');
                        selected.dataset.balance = body.balance;
                        selected.dataset.equity = body.equity;
                        selected.dataset.freeMargin = body.equity;
                        selected.querySelector('[data-money-value]')?.setAttribute('data-money-value', body.balance);
                        selectAccount(selected);
                        closeScreens();
                    } catch (error) {
                        window.alert(error.message || 'Unable to save the demo balance.');
                    } finally {
                        if (saveButton) saveButton.disabled = false;
                    }
                });

                formatMoneyElements();
                const rememberedId = sessionStorage.getItem(selectionKey);
                const sheetOptions = Array.from(accountSheet.querySelectorAll('.cp-account-option'));
                const rememberedAccount = sheetOptions.find((option) => option.dataset.accountId === rememberedId || option.dataset.accountId.replace(/^(?:crm-|terminal-)/, '') === rememberedId);
                const initialAccount = rememberedAccount || accountSheet.querySelector('.cp-account-option');
                if (initialAccount) selectAccount(initialAccount);
            })();
        </script>
    @endif
@endpush
