@extends('customer_portal.layouts.user')

@section('title', __('Deposit Methods'))

@section('content')
    @php($selectedAccount = $forexAccounts->first())
    <div class="cp-deposit-page">
        <header class="cp-flow-header">
            <a href="{{ route('user.dashboard') }}" class="cp-flow-icon" aria-label="{{ __('Back') }}">‹</a>
            <h1>{{ __('Deposit Methods') }}</h1>
            <a href="{{ route('user.dashboard') }}" class="cp-flow-icon" aria-label="{{ __('Close') }}">×</a>
        </header>

        @if($selectedAccount)
            <section class="cp-deposit-account" aria-label="{{ __('Selected account') }}">
                <div>
                    <strong>{{ $selectedAccount->schema?->title ?: $selectedAccount->account_name ?: __('Standard') }} <em>{{ __('Real') }}</em></strong>
                    <b>{{ number_format((float) $selectedAccount->balance, 2) }} {{ strtoupper($selectedAccount->currency) }}</b>
                    <small>#{{ $selectedAccount->trading_account_number ?: $selectedAccount->login }}</small>
                </div>
                <span aria-hidden="true">⌄</span>
            </section>
        @endif

        <section class="cp-deposit-method-section">
            <p class="cp-deposit-eyebrow">{{ __('SAVED METHODS') }}</p>
            <div class="cp-deposit-tiles">
                <a class="cp-deposit-tile cp-mpesa-tile" href="{{ route('user.deposit.mpesa.create', ['account' => $selectedAccount?->id]) }}">
                    <span class="cp-mpesa-logo" aria-hidden="true"><i>M</i>-Pesa</span>
                    <strong>{{ __('M-Pesa') }}</strong>
                </a>
            </div>
        </section>

        <section class="cp-deposit-method-section">
            <p class="cp-deposit-eyebrow">{{ __('AVAILABLE METHODS') }}</p>
            <div class="cp-deposit-tiles">
                <span class="cp-deposit-tile"><span class="cp-deposit-method-logo cp-card-logo">VISA <i>&bull;</i></span><strong>{{ __('Credit/Debit Cards') }}</strong></span>
                <span class="cp-deposit-tile"><span class="cp-deposit-method-logo cp-apple-logo">Apple Pay</span><strong>{{ __('Apple Pay') }}</strong></span>
                <span class="cp-deposit-tile"><span class="cp-deposit-method-logo cp-google-logo">G Pay</span><strong>{{ __('Google Pay') }}</strong></span>
            </div>
        </section>

        <section class="cp-deposit-method-section">
            <p class="cp-deposit-eyebrow">{{ __('DISABLED METHODS') }}</p>
            <p class="cp-deposit-note">{{ __('Under maintenance') }}</p>
            <div class="cp-deposit-tiles"><span class="cp-deposit-tile is-disabled"><span class="cp-deposit-method-logo">⌂</span><strong>{{ __('Local Bank Transfer') }}</strong></span></div>
        </section>
    </div>
@endsection
