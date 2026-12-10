@extends('customer_portal.layouts.user')

@section('title', __('Markets'))
@section('body_class', 'cp-market-body')

@php
    $formatAmount = function ($amount, $currency) {
        if ($amount === null) {
            return '—';
        }

        $amount = number_format((float) $amount, 2);
        return $currency === 'USD' ? '$'.$amount : trim($currency.' '.$amount);
    };
    $formatProfitLoss = function ($amount, $currency) use ($formatAmount) {
        if ($amount === null) {
            return '—';
        }

        $formatted = $formatAmount(abs($amount), $currency);
        return ($amount < 0 ? '-' : '+').$formatted;
    };
@endphp

@section('header_account')
    @if($marketAccounts->isNotEmpty())
        @php
            $selectedMarketAccount = $marketAccounts->first();
        @endphp
        <button class="cp-market-account" id="market-account-toggle" type="button" aria-haspopup="dialog" aria-expanded="false" aria-controls="market-account-sheet">
            <span class="cp-market-account-badge" id="market-account-environment">{{ $selectedMarketAccount['environment'] }}</span>
            <span class="cp-market-account-values">
                <strong id="market-account-balance">{{ $formatAmount($selectedMarketAccount['balance'], $selectedMarketAccount['currency']) }}</strong>
                <em id="market-account-profit-loss" class="{{ is_numeric($selectedMarketAccount['profit_loss']) ? ($selectedMarketAccount['profit_loss'] >= 0 ? 'is-positive' : 'is-negative') : '' }}">{{ $formatProfitLoss($selectedMarketAccount['profit_loss'], $selectedMarketAccount['currency']) }}</em>
            </span>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5"/></svg>
        </button>
    @endif
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('customer-portal/markets.css') }}">
@endpush

@section('content')
    <div class="cp-markets-page">
        <div class="cp-markets-heading">
            <h1>{{ __('Markets') }}</h1>
            <button class="cp-markets-search-toggle" id="markets-search-toggle" type="button" aria-label="{{ __('Search markets') }}" aria-expanded="false" aria-controls="markets-search">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="7.2"/><path d="m16 16 5 5"/></svg>
            </button>
        </div>

        <label class="cp-markets-search" id="markets-search" hidden>
            <span class="sr-only">{{ __('Search markets') }}</span>
            <input id="markets-search-input" type="search" autocomplete="off" placeholder="{{ __('Search') }}">
        </label>

        @if($marketDataWarning)
            <div class="cp-markets-warning" role="status">{{ $marketDataWarning }}</div>
        @endif

        <div class="cp-markets-tabs" role="tablist" aria-label="{{ __('Market categories') }}">
            <span class="cp-markets-edit" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="m14 5 5 5M4 20l4.3-.9L19 8.4a2.1 2.1 0 0 0-3-3L5.3 16.1 4 20Z"/></svg>
            </span>
            <button class="cp-market-tab is-active" type="button" role="tab" aria-selected="true" data-market-category="Popular">{{ __('Popular') }}</button>
            <button class="cp-market-tab" type="button" role="tab" aria-selected="false" data-market-category="Forex">{{ __('Forex') }}</button>
            <button class="cp-market-tab" type="button" role="tab" aria-selected="false" data-market-category="Stocks CFDs">{{ __('Stocks CFDs') }}</button>
        </div>

        <section class="cp-market-list" aria-label="{{ __('Market instruments') }}" id="market-list">
            @if($marketInstruments->isEmpty())
                <div class="cp-markets-empty">{{ __('No enabled market instruments are available.') }}</div>
            @else
            @foreach($marketInstruments as $instrument)
                @php
                    $quote = $quotes[$instrument['symbol']] ?? null;
                    $change = $quote['percent_change'] ?? null;
                    $changeClass = is_numeric($change) ? ((float) $change >= 0 ? 'is-positive' : 'is-negative') : '';
                    $displayPrice = is_array($quote) && is_numeric($quote['price'] ?? null)
                        ? number_format((float) $quote['price'], (int) ($quote['precision'] ?? 0), '.', ',')
                        : '—';
                    $changePrecision = is_numeric($change)
                        && (float) $change !== 0.0
                        && abs((float) $change) < 0.01
                            ? 4
                            : 2;
                    $displayChange = is_numeric($change)
                        ? ((float) $change > 0 ? '+' : '').number_format((float) $change, $changePrecision).'%'
                        : '—';
                    $marketState = !is_array($quote)
                        ? __('Quote unavailable')
                        : (is_bool($quote['market_open'] ?? null)
                            ? ($quote['market_open'] ? __('Market Open') : __('Market Closed'))
                            : __('Market status unavailable'));
                @endphp
                <article
                    class="cp-market-row"
                    data-market-row
                    data-category="{{ $instrument['category'] }}"
                    data-symbol="{{ strtolower($instrument['symbol']) }}"
                    data-description="{{ strtolower($instrument['description']) }}"
                >
                    <span class="cp-market-icon cp-market-icon-{{ $instrument['icon'] }}" aria-hidden="true">
                        @switch($instrument['icon'])
                            @case('jp225')
                                <span class="cp-market-flag">🇯🇵<small>JP225</small></span>
                                @break
                            @case('us100')
                                <span class="cp-market-flag">🇺🇸<small>US100</small></span>
                                @break
                            @case('us-jp')
                                <span class="cp-market-flags"><i>🇺🇸</i><i>🇯🇵</i></span>
                                @break
                            @case('eu-us')
                                <span class="cp-market-flags"><i>🇪🇺</i><i>🇺🇸</i></span>
                                @break
                            @case('gb-us')
                                <span class="cp-market-flags"><i>🇬🇧</i><i>🇺🇸</i></span>
                                @break
                            @case('forex')
                                <span class="cp-market-flags">
                                    <i><img src="{{ asset('customer-portal/flags/'.$instrument['base_flag'].'.svg') }}" alt=""></i>
                                    <i><img src="{{ asset('customer-portal/flags/'.$instrument['quote_flag'].'.svg') }}" alt=""></i>
                                </span>
                                @break
                            @case('oil')
                                <svg viewBox="0 0 24 24"><path d="M12 2C9 7 5 11 5 15a7 7 0 0 0 14 0c0-4-4-8-7-13Z"/></svg>
                                @break
                            @case('silver')
                            @case('gold')
                                <svg viewBox="0 0 24 24"><rect x="3" y="5" width="8" height="6" rx="2"/><rect x="13" y="5" width="8" height="6" rx="2"/><rect x="8" y="13" width="8" height="6" rx="2"/></svg>
                                @break
                        @endswitch
                    </span>
                    <div class="cp-market-instrument">
                        <strong>{{ $instrument['display_symbol'] }}</strong>
                        <span>{{ $marketState }}</span>
                    </div>
                    <div class="cp-market-quote">
                        <strong>{{ $displayPrice }}</strong>
                        <span class="{{ $changeClass }}">{{ $displayChange }}</span>
                    </div>
                </article>
            @endforeach
            @endif
            <p class="cp-markets-no-results" id="markets-no-results" hidden>{{ __('No markets match your search.') }}</p>
        </section>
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
                            data-profit-loss="{{ $account['profit_loss'] }}"
                            aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                        >
                            <span class="cp-option-copy">
                                <strong>{{ $account['label'] }}{{ $account['number'] ? ' #'.$account['number'] : '' }}</strong>
                                <small>{{ $account['currency'] }}</small>
                            </span>
                            <span class="cp-option-balance">
                                <strong>{{ $formatAmount($account['balance'], $account['currency']) }}</strong>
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
            const categoryTabs = Array.from(document.querySelectorAll('.cp-market-tab'));
            const marketRows = Array.from(document.querySelectorAll('[data-market-row]'));
            const searchToggle = document.getElementById('markets-search-toggle');
            const searchBox = document.getElementById('markets-search');
            const searchInput = document.getElementById('markets-search-input');
            const noResults = document.getElementById('markets-no-results');
            let activeCategory = 'Popular';

            function filterMarkets() {
                const search = (searchInput ? searchInput.value : '').trim().toLowerCase();
                let visibleRows = 0;
                marketRows.forEach((row) => {
                    const categoryMatches = activeCategory === 'Popular' || row.dataset.category === activeCategory;
                    const searchMatches = !search || (row.dataset.symbol + ' ' + row.dataset.description).includes(search);
                    row.hidden = !categoryMatches || !searchMatches;
                    if (!row.hidden) visibleRows++;
                });
                if (noResults) noResults.hidden = marketRows.length === 0 || visibleRows > 0;
            }

            categoryTabs.forEach((tab) => tab.addEventListener('click', () => {
                activeCategory = tab.dataset.marketCategory;
                categoryTabs.forEach((item) => {
                    const selected = item === tab;
                    item.classList.toggle('is-active', selected);
                    item.setAttribute('aria-selected', selected ? 'true' : 'false');
                });
                filterMarkets();
            }));

            if (searchToggle && searchBox && searchInput) {
                searchToggle.addEventListener('click', () => {
                    const opening = searchBox.hidden;
                    searchBox.hidden = !opening;
                    searchToggle.setAttribute('aria-expanded', opening ? 'true' : 'false');
                    if (opening) searchInput.focus();
                    else {
                        searchInput.value = '';
                        filterMarkets();
                    }
                });
                searchInput.addEventListener('input', filterMarkets);
            }

            const sheet = document.getElementById('market-account-sheet');
            const accountToggle = document.getElementById('market-account-toggle');
            const accountOptions = Array.from(document.querySelectorAll('.js-market-account-option'));
            const closeButtons = document.querySelectorAll('.js-market-account-close');
            const selectionKey = 'customer-portal-account-{{ auth()->id() }}';
            const balanceElement = document.getElementById('market-account-balance');
            const profitLossElement = document.getElementById('market-account-profit-loss');
            const environmentElement = document.getElementById('market-account-environment');

            function money(amount, currency) {
                if (amount === '' || amount === null || amount === 'null') return '—';
                const number = Number(amount);
                if (!Number.isFinite(number)) return '—';
                const formatted = number.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                return currency === 'USD' ? '$' + formatted : (currency ? currency + ' ' : '') + formatted;
            }

            function selectAccount(option) {
                const data = option.dataset;
                if (balanceElement) balanceElement.textContent = money(data.balance, data.currency);
                const amount = data.profitLoss === '' || data.profitLoss === 'null' ? null : Number(data.profitLoss);
                if (profitLossElement) {
                    profitLossElement.textContent = amount === null || !Number.isFinite(amount)
                        ? '—'
                        : (amount < 0 ? '-' : '+') + money(Math.abs(amount), data.currency);
                    profitLossElement.classList.toggle('is-positive', amount !== null && Number.isFinite(amount) && amount >= 0);
                    profitLossElement.classList.toggle('is-negative', amount !== null && Number.isFinite(amount) && amount < 0);
                }
                if (environmentElement) environmentElement.textContent = data.environment;
                accountOptions.forEach((item) => item.setAttribute('aria-selected', item === option ? 'true' : 'false'));
                sessionStorage.setItem(selectionKey, data.accountId);
                closeSheet();
            }

            function closeSheet() {
                if (!sheet) return;
                sheet.hidden = true;
                sheet.setAttribute('aria-hidden', 'true');
                if (accountToggle) accountToggle.setAttribute('aria-expanded', 'false');
                document.body.classList.remove('cp-lock-scroll');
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

            filterMarkets();
        })();
    </script>
@endpush
