@extends('customer_portal.layouts.user')

@section('title', __('Transfer funds'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('customer-portal/account-management.css') }}">
@endpush

@section('content')
    <div class="cp-management cp-transfer-page">
        <a class="cp-management-back" href="{{ route('user.account-management.show', $sourceAccount->id) }}">← {{ __('Back to account') }}</a>

        <div class="cp-management-title">
            <div>
                <span class="cp-eyebrow">{{ __('ACCOUNT SERVICES') }}</span>
                <h1>{{ __('Transfer funds') }}</h1>
            </div>
        </div>

        @if($errors->any())
            <div class="cp-management-alert cp-management-error" role="alert">{{ $errors->first() }}</div>
        @endif
        @if(!$transferEnabled)
            <div class="cp-management-alert" role="status">{{ __('Internal transfers are not enabled for your profile.') }}</div>
        @elseif($destinationAccounts->isEmpty())
            <div class="cp-management-alert" role="status">{{ __('You need another active trading account in the same environment and currency to transfer funds.') }}</div>
        @else
            @if($pendingTransfer)
                <div class="cp-management-alert" role="status">{{ __('A previous transfer attempt is awaiting confirmation. Retry the same details to safely complete or confirm it.') }}</div>
            @endif
            <section class="cp-management-card cp-transfer-card">
                <div class="cp-management-section-heading">
                    <div>
                        <span class="cp-eyebrow">{{ __('INTERNAL TRANSFER') }}</span>
                        <h2>{{ __('Move funds between your accounts') }}</h2>
                    </div>
                </div>
                <p class="cp-management-copy">{{ __('Transfers are processed instantly between your own active accounts. Only accounts with the same environment and currency are available.') }}</p>

                <form class="cp-transfer-form" method="post" action="{{ route('user.account-management.transfer.submit', $sourceAccount->id) }}">
                    @csrf
                    <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $transferKey) }}">

                    <div class="cp-transfer-from">
                        <span class="cp-eyebrow">{{ __('FROM ACCOUNT') }}</span>
                        <strong>{{ $sourceAccount->account_name ?: __('Trading account') }}</strong>
                        <span>#{{ $sourceAccount->trading_account_number }} · {{ $sourceAccount->currency }} · {{ ucfirst(strtolower((string) $sourceAccount->trading_environment)) }}</span>
                    </div>

                    <label for="destination_account_id">{{ __('To account') }}</label>
                    <select id="destination_account_id" name="destination_account_id" required>
                        <option value="" disabled @selected(!old('destination_account_id', $pendingTransfer?->destination_forex_account_id))>{{ __('Select an account') }}</option>
                        @foreach($destinationAccounts as $destinationAccount)
                            <option value="{{ $destinationAccount->id }}" @selected((string) old('destination_account_id', $pendingTransfer?->destination_forex_account_id) === (string) $destinationAccount->id)>
                                {{ $destinationAccount->account_name ?: __('Trading account') }} · #{{ $destinationAccount->trading_account_number }}
                            </option>
                        @endforeach
                    </select>

                    <label for="transfer-amount">{{ __('Amount') }}</label>
                    <div class="cp-transfer-amount">
                        <input
                            id="transfer-amount"
                            name="amount"
                            type="number"
                            inputmode="decimal"
                            min="{{ $minimumTransfer }}"
                            max="{{ $maximumTransfer }}"
                            step="0.01"
                            required
                            value="{{ old('amount', $pendingTransfer?->amount) }}"
                            placeholder="0.00"
                        >
                        <span>{{ $sourceAccount->currency }}</span>
                    </div>
                    <small class="cp-transfer-limits">{{ __('Minimum :min and maximum :max :currency per transfer.', [
                        'min' => $minimumTransfer,
                        'max' => $maximumTransfer,
                        'currency' => $sourceAccount->currency,
                    ]) }}</small>

                    <label class="cp-management-check cp-transfer-confirm">
                        <input type="checkbox" name="confirm_transfer" value="1" required @checked(old('confirm_transfer'))>
                        <span>{{ __('I confirm the amount and destination. The transfer will be immediate.') }}</span>
                    </label>

                    <button class="cp-management-button cp-transfer-submit" type="submit">{{ __('Transfer now') }}</button>
                </form>
            </section>
        @endif
    </div>
@endsection
