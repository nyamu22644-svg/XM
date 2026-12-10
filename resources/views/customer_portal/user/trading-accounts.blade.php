@extends('customer_portal.layouts.user')

@section('title', __('Portfolio'))

@section('content')
    @php
        $currencyCountries = ['USD' => 'us', 'EUR' => 'eu', 'GBP' => 'gb', 'JPY' => 'jp', 'CHF' => 'ch', 'CAD' => 'ca', 'AUD' => 'au', 'NZD' => 'nz', 'ZAR' => 'za'];
        $accountFlag = fn ($currency) => $currencyCountries[strtoupper((string) $currency)] ?? 'default';
    @endphp

    <div class="cp-module-page">
        <header class="cp-module-header">
            <div>
                <h1>{{ __('Portfolio') }}</h1>
                <p>{{ __('Your trading accounts') }}</p>
            </div>
            <a class="cp-module-primary" href="#open-account">{{ __('Open account') }}</a>
        </header>

        @if(session('success'))
            <div class="cp-module-notice cp-module-notice-success" role="status">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="cp-module-notice cp-module-notice-error" role="alert">{{ $errors->first() }}</div>
        @endif
        @if(session('trading_credentials'))
            <div class="cp-module-notice cp-module-notice-success" role="status">
                {{ __('Account :number created. Save this one-time password now: :password', ['number' => session('trading_credentials.accountNumber'), 'password' => session('trading_credentials.password')]) }}
            </div>
        @endif

        <section class="cp-account-list" aria-label="{{ __('Trading accounts') }}">
            @forelse($accounts as $account)
                @php
                    $number = $account->trading_account_number ?: $account->login;
                    $name = $account->schema?->title ?: $account->account_name ?: __('Standard');
                    $environment = strtoupper((string) ($account->trading_environment ?: $account->account_type));
                @endphp
                <article class="cp-portfolio-account">
                    <span class="cp-account-list-flag cp-flag-{{ $accountFlag($account->currency) }}" aria-hidden="true"></span>
                    <div class="cp-portfolio-account-copy">
                        <strong>{{ $name }} #{{ $number }}</strong>
                        <span>{{ $environment === 'REAL' ? __('Real') : __('Demo') }} · MT5 {{ $name }} · {{ $account->currency }}</span>
                    </div>
                    <div class="cp-portfolio-account-actions">
                        <a href="{{ route('user.account-management.show', $account->id) }}">{{ __('Manage') }}</a>
                        @if($terminalUrl)
                            <a href="{{ $terminalUrl }}" target="_blank" rel="noopener">{{ __('Trade') }}</a>
                        @endif
                    </div>
                </article>
            @empty
                <div class="cp-portfolio-empty">
                    <p>{{ __('You do not have a trading account yet.') }}</p>
                </div>
            @endforelse
        </section>

        <section class="cp-open-account" id="open-account">
            <div class="cp-section-heading">
                <div><h2>{{ __('Open a new account') }}</h2><p>{{ __('Choose an account type, environment, and leverage.') }}</p></div>
            </div>
            @if($schemas->isEmpty())
                <div class="cp-module-notice">{{ __('No account types are available right now. Please contact support.') }}</div>
            @else
                <div class="cp-account-type-grid">
                    @foreach($schemas as $schema)
                        @php $leverages = array_values(array_filter(array_map('trim', explode(',', (string) $schema->leverage)))); @endphp
                        <form class="cp-account-type-card" method="POST" action="{{ route('user.trading-accounts.store') }}">
                            @csrf
                            <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                            <input type="hidden" name="schema_id" value="{{ $schema->id }}">
                            <h3>{{ $schema->title }}</h3>
                            <label>{{ __('Environment') }}
                                <select name="environment" required>
                                    @if($schema->trading_real_group_code)<option value="REAL">{{ __('Real') }}</option>@endif
                                    @if($schema->trading_demo_group_code)<option value="DEMO">{{ __('Demo') }}</option>@endif
                                </select>
                            </label>
                            <label>{{ __('Leverage') }}
                                <select name="leverage" required>
                                    @foreach($leverages as $leverage)<option value="{{ $leverage }}">{{ $leverage }}:1</option>@endforeach
                                </select>
                            </label>
                            <label>{{ __('Account name') }}
                                <input name="account_name" maxlength="80" required value="{{ old('account_name', $schema->title) }}">
                            </label>
                            <button type="submit">{{ __('Create account') }}</button>
                        </form>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
