<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ setting('site_title', 'global') }} - @yield('title', __('Home'))</title>
    @notifyCss
    <link rel="stylesheet" href="{{ asset('customer-portal/dashboard.css') }}">
    @stack('styles')
</head>
<body class="@if(!empty($branchFormToPrompt)) cp-lock-scroll @endif @yield('body_class')">
@php($customerTerminalUrl = $terminalUrl ?? rtrim((string) env('TRADING_TERMINAL_URL'), '/'))
@include('notify::components.notify')
<div class="cp-shell">
    <aside class="cp-rail" aria-label="{{ __('Primary navigation') }}">
        <a class="cp-brand" href="{{ route('user.dashboard') }}" aria-label="XM">
            <span class="cp-xm-mark" aria-hidden="true"><i></i>XM</span>
        </a>
        <nav class="cp-rail-nav">
            <a class="cp-nav-item {{ request()->routeIs('user.dashboard') ? 'is-active' : '' }}" href="{{ route('user.dashboard') }}" aria-label="{{ __('Home') }}" title="{{ __('Home') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1V10Z"/></svg>
            </a>
            <a class="cp-nav-item {{ request()->routeIs('user.markets.*') ? 'is-active' : '' }}" href="{{ route('user.markets.index') }}" aria-label="{{ __('Markets') }}" title="{{ __('Markets') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 17 9 11l4 4 8-9M15 6h6v6"/></svg>
            </a>
            <a class="cp-nav-item {{ request()->routeIs('user.trades.*', 'user.trading-accounts.*', 'user.account-management.*') ? 'is-active' : '' }}" href="{{ route('user.trades.index') }}" aria-label="{{ __('Portfolio') }}" title="{{ __('Portfolio') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="7" width="18" height="14" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2m-13 5h18m-11 0v2h4v-2"/></svg>
            </a>
            <span class="cp-nav-item is-disabled" aria-disabled="true" title="{{ __('Competitions') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 21h8m-4-4v4m-5-18h10v5a5 5 0 0 1-10 0V3Zm0 2H4v2a4 4 0 0 0 4 4m8-6h4v2a4 4 0 0 1-4 4"/></svg>
            </a>
            <a class="cp-nav-item {{ request()->routeIs('user.more.*') ? 'is-active' : '' }}" href="{{ route('user.more.index') }}" aria-label="{{ __('More') }}" title="{{ __('More') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><rect x="14" y="14" width="6" height="6" rx="1"/></svg>
            </a>
        </nav>
        <a class="cp-nav-item cp-support-link" href="{{ route('user.ticket.index') }}" aria-label="{{ __('Support') }}" title="{{ __('Support') }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 13v-2a8 8 0 0 1 16 0v2m-16 0v4a2 2 0 0 0 2 2h2v-7H6a2 2 0 0 0-2 2Zm16 0v4a2 2 0 0 1-2 2h-2v-7h2a2 2 0 0 1 2 2Zm-8 7h3"/></svg>
        </a>
    </aside>

    <div class="cp-main">
        <header class="cp-header">
            @yield('header_account')
            <div class="cp-header-actions">
                <a class="cp-icon-button" href="{{ route('user.notification.all') }}" aria-label="{{ __('Notifications') }}" title="{{ __('Notifications') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12h4"/></svg>
                </a>
                <a class="cp-icon-button" href="{{ route('user.wallet.index') }}" aria-label="{{ __('Wallet') }}" title="{{ __('Wallet') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="15" rx="2"/><path d="M3 9h18m-5 5h2"/></svg>
                </a>
                <a class="cp-profile-button" href="{{ route('user.setting.profile') }}" aria-label="{{ __('Profile') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="9" r="3"/><path d="M6.5 19a5.5 5.5 0 0 1 11 0"/></svg>
                </a>
            </div>
        </header>

        <main class="cp-content">
            @yield('content')
        </main>
    </div>
</div>

<nav class="cp-bottom-nav" aria-label="{{ __('Primary navigation') }}">
    <a class="cp-bottom-item {{ request()->routeIs('user.dashboard') ? 'is-active' : '' }}" href="{{ route('user.dashboard') }}">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1V10Z"/></svg>
        <span>{{ __('Home') }}</span>
    </a>
    <a class="cp-bottom-item {{ request()->routeIs('user.markets.*') ? 'is-active' : '' }}" href="{{ route('user.markets.index') }}">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 17 9 11l4 4 8-9M15 6h6v6"/></svg>
        <span>{{ __('Markets') }}</span>
    </a>
    @if($customerTerminalUrl)
        <a class="cp-bottom-item" href="{{ $customerTerminalUrl }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19V5m0 14h16M8 15l3-4 3 2 5-7"/></svg>
            <span>{{ __('Trade') }}</span>
        </a>
    @else
        <span class="cp-bottom-item is-disabled" aria-disabled="true">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19V5m0 14h16M8 15l3-4 3 2 5-7"/></svg>
            <span>{{ __('Trade') }}</span>
        </span>
    @endif
    <a class="cp-bottom-item {{ request()->routeIs('user.trades.*', 'user.trading-accounts.*', 'user.account-management.*') ? 'is-active' : '' }}" href="{{ route('user.trades.index') }}">
        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18m-13 5h4"/></svg>
        <span>{{ __('Portfolio') }}</span>
    </a>
    <a class="cp-bottom-item {{ request()->routeIs('user.more.*') ? 'is-active' : '' }}" href="{{ route('user.more.index') }}">
        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><rect x="14" y="14" width="6" height="6" rx="1"/></svg>
        <span>{{ __('More') }}</span>
    </a>
</nav>

<div id="secure-data" hidden></div>
@include('frontend::include.__script')
@stack('scripts')
</body>
</html>
