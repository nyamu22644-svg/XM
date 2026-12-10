@extends('customer_portal.layouts.user')

@section('title', __('Trades'))
@section('body_class', 'cp-market-body cp-trades-body')

@php
    $formatBalance = function ($amount, $currency) {
        if ($amount === null) {
            return '—';
        }

        $amount = number_format((float) $amount, 2);
        return $currency === 'USD' ? '$'.$amount : trim($currency.' '.$amount);
    };
@endphp

@push('styles')
    <link rel="stylesheet" href="{{ asset('customer-portal/markets.css') }}">
    <link rel="stylesheet" href="{{ asset('customer-portal/trades.css') }}">
@endpush

@section('header_account')
    @if($marketAccounts->isNotEmpty())
        @php($selectedMarketAccount = $marketAccounts->first())
        <button class="cp-market-account cp-trades-account" id="market-account-toggle" type="button" aria-haspopup="dialog" aria-expanded="false" aria-controls="market-account-sheet">
            <span class="cp-market-account-badge" id="market-account-environment">{{ $selectedMarketAccount['environment'] }}</span>
            <span class="cp-market-account-values">
                <strong id="market-account-balance">{{ $formatBalance($selectedMarketAccount['balance'], $selectedMarketAccount['currency']) }}</strong>
            </span>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5"/></svg>
        </button>
    @endif
@endsection

@section('content')
    <div class="cp-trades-page">
        <header class="cp-trades-heading">
            <h1>{{ __('Trades') }}</h1>
            <span class="cp-trades-filter" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M4 7h10m4 0h2M4 17h2m4 0h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/></svg>
            </span>
        </header>

        <div class="cp-trades-tabs" role="tablist" aria-label="{{ __('Trade activity') }}">
            <button class="cp-trades-tab is-active" type="button" role="tab" aria-selected="true" aria-controls="trade-panel-open" id="trade-tab-open" data-trades-tab="open">{{ __('Open Positions') }}</button>
            <button class="cp-trades-tab" type="button" role="tab" aria-selected="false" aria-controls="trade-panel-pending" id="trade-tab-pending" data-trades-tab="pending">{{ __('Pending Orders') }}</button>
            <button class="cp-trades-tab" type="button" role="tab" aria-selected="false" aria-controls="trade-panel-history" id="trade-tab-history" data-trades-tab="history">{{ __('History') }}</button>
            <button class="cp-trades-tab" type="button" role="tab" aria-selected="false" aria-controls="trade-panel-alerts" id="trade-tab-alerts" data-trades-tab="alerts">{{ __('Price Alert') }}</button>
        </div>

        <section class="cp-trades-panel" role="tabpanel" id="trade-panel-open" aria-labelledby="trade-tab-open" data-trades-panel="open">
            <div class="cp-trades-empty">
                <div class="cp-trades-empty-icon" aria-hidden="true">
                    <span class="cp-trades-ring cp-trades-ring-outer"></span>
                    <span class="cp-trades-ring cp-trades-ring-middle"></span>
                    <span class="cp-trades-ring cp-trades-ring-inner"></span>
                    <svg viewBox="0 0 64 64"><path d="M32 13v38M13 32h38"/></svg>
                </div>
                <p>{{ __('Nothing here yet!') }}</p>
                @if($terminalUrl)
                    <a class="cp-trades-open" href="{{ $terminalUrl }}" target="_blank" rel="noopener">{{ __('Open a position') }}</a>
                @else
                    <button class="cp-trades-open" type="button" disabled title="{{ __('Trading terminal is not configured.') }}">{{ __('Open a position') }}</button>
                @endif
            </div>
        </section>

        @foreach(['pending', 'history', 'alerts'] as $tab)
            <section class="cp-trades-panel" role="tabpanel" id="trade-panel-{{ $tab }}" aria-labelledby="trade-tab-{{ $tab }}" data-trades-panel="{{ $tab }}" hidden>
                <div class="cp-trades-empty">
                    <div class="cp-trades-empty-icon" aria-hidden="true">
                        <span class="cp-trades-ring cp-trades-ring-outer"></span>
                        <span class="cp-trades-ring cp-trades-ring-middle"></span>
                        <span class="cp-trades-ring cp-trades-ring-inner"></span>
                        <svg viewBox="0 0 64 64"><path d="M32 13v38M13 32h38"/></svg>
                    </div>
                    <p>{{ __('Nothing here yet!') }}</p>
                </div>
            </section>
        @endforeach
    </div>

    @if($marketAccounts->isNotEmpty())
        <div class="cp-sheet-overlay" id="market-account-sheet" hidden aria-hidden="true">
            <button class="cp-sheet-backdrop js-market-account-close" type="button" aria-label="{{ __('Close account selector') }}"></button>
            <section class="cp-sheet cp-account-panel" role="dialog" aria-modal="true" aria-labelledby="market-account-title">
                <div class="cp-sheet-handle" aria-hidden="true"></div>
                <div class="cp-sheet-heading">
                    <h2 id="market-account-title">{{ __('Select Account') }}</h2>
                    <button class="cp-sheet-close js-market-account-close" type="button" aria-label="{{ __('Close account selector') }}">×</button>
                </div>
                <div class="cp-account-options">
                    @foreach($marketAccounts as $account)
                        <button
                            class="cp-account-option js-market-account-option"
                            type="button"
                            data-account-id="{{ $account['id'] }}"
                            data-environment="{{ $account['environment'] }}"
                            data-currency="{{ $account['currency'] }}"
                            data-balance="{{ $account['balance'] }}"
                            aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                        >
                            <span class="cp-option-copy">
                                <strong>{{ $account['label'] }}{{ $account['number'] ? ' #'.$account['number'] : '' }}</strong>
                                <small>{{ $account['currency'] }}</small>
                            </span>
                            <span class="cp-option-balance">
                                <strong>{{ $formatBalance($account['balance'], $account['currency']) }}</strong>
                            </span>
                        </button>
                    @endforeach
                </div>
            </section>
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        (function () {
            const tabs = Array.from(document.querySelectorAll('[data-trades-tab]'));
            const panels = Array.from(document.querySelectorAll('[data-trades-panel]'));

            tabs.forEach((tab) => tab.addEventListener('click', () => {
                const selected = tab.dataset.tradesTab;
                tabs.forEach((item) => {
                    const active = item === tab;
                    item.classList.toggle('is-active', active);
                    item.setAttribute('aria-selected', active ? 'true' : 'false');
                });
                panels.forEach((panel) => {
                    panel.hidden = panel.dataset.tradesPanel !== selected;
                });
            }));

            const sheet = document.getElementById('market-account-sheet');
            const accountToggle = document.getElementById('market-account-toggle');
            const accountOptions = Array.from(document.querySelectorAll('.js-market-account-option'));
            const closeButtons = document.querySelectorAll('.js-market-account-close');
            const selectionKey = 'customer-portal-account-{{ auth()->id() }}';
            const balanceElement = document.getElementById('market-account-balance');
            const environmentElement = document.getElementById('market-account-environment');

            function closeSheet() {
                if (!sheet) return;
                sheet.hidden = true;
                sheet.setAttribute('aria-hidden', 'true');
                if (accountToggle) accountToggle.setAttribute('aria-expanded', 'false');
                document.body.classList.remove('cp-lock-scroll');
            }

            function selectAccount(option) {
                const data = option.dataset;
                const amount = data.balance === '' || data.balance === 'null' ? null : Number(data.balance);
                const currency = data.currency;
                if (balanceElement) {
                    if (amount === null || !Number.isFinite(amount)) {
                        balanceElement.textContent = '—';
                    } else {
                        const formatted = amount.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                        balanceElement.textContent = currency === 'USD' ? '$' + formatted : (currency ? currency + ' ' : '') + formatted;
                    }
                }
                if (environmentElement) environmentElement.textContent = data.environment;
                accountOptions.forEach((item) => item.setAttribute('aria-selected', item === option ? 'true' : 'false'));
                sessionStorage.setItem(selectionKey, data.accountId);
                closeSheet();
            }

            if (sheet && accountToggle) {
                accountToggle.addEventListener('click', () => {
                    sheet.hidden = false;
                    sheet.setAttribute('aria-hidden', 'false');
                    accountToggle.setAttribute('aria-expanded', 'true');
                    document.body.classList.add('cp-lock-scroll');
                });
                closeButtons.forEach((button) => button.addEventListener('click', closeSheet));
                accountOptions.forEach((option) => option.addEventListener('click', () => selectAccount(option)));
                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape' && !sheet.hidden) closeSheet();
                });

                const selectedId = sessionStorage.getItem(selectionKey);
                const selectedOption = accountOptions.find((option) => option.dataset.accountId === selectedId || option.dataset.accountId.replace(/^crm-/, '') === selectedId) || accountOptions[0];
                if (selectedOption) selectAccount(selectedOption);
            }
        })();
    </script>
@endpush
