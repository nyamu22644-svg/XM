@extends('customer_portal.layouts.user')
@section('title', __('Transaction history'))
@section('content')
<div class="cp-module-page">
    <header class="cp-module-header"><div><h1>{{ __('Transaction history') }}</h1><p>{{ __('Deposits, withdrawals, transfers, and account activity.') }}</p></div><a class="cp-module-primary" href="{{ route('user.deposit.methods') }}">{{ __('Deposit') }}</a></header>
    <form class="cp-history-filters" method="GET">
        <select name="transaction_date"><option value="">{{ __('All dates') }}</option><option value="3_days" @selected(request('transaction_date') === '3_days')>{{ __('Last 3 days') }}</option><option value="1_month" @selected(request('transaction_date') === '1_month')>{{ __('Last month') }}</option><option value="3_months" @selected(request('transaction_date') === '3_months')>{{ __('Last 3 months') }}</option></select>
        <select name="transaction_type"><option value="">{{ __('All activity') }}</option>@foreach(getFilteredTxnTypes() as $type)@if($type->value !== 'ib_bonus')<option value="{{ $type->value }}" @selected(request('transaction_type') === $type->value)>{{ $type->label() }}</option>@endif@endforeach</select>
        <select name="forex_account"><option value="">{{ __('All accounts') }}</option>@foreach($realForexAccounts as $account)<option value="{{ $account->login }}" @selected(request('forex_account') == $account->login)>{{ $account->account_name ?: '#'.$account->login }}</option>@endforeach</select>
        <button type="submit">{{ __('Apply') }}</button>
    </form>
    <section class="cp-history-list">
        @forelse($transactions as $transaction)
            @php $isCredit = in_array($transaction->type->value ?? $transaction->type, ['deposit', 'add', 'bonus', 'ib_bonus']); $status = $transaction->status->value ?? $transaction->status; @endphp
            <article class="cp-history-row"><span class="cp-history-icon {{ $isCredit ? 'is-credit' : '' }}">{{ $isCredit ? '+' : '−' }}</span><div><strong>{{ $transaction->description ?: ucfirst(str_replace('_', ' ', $transaction->type->value ?? $transaction->type)) }}</strong><small>{{ $transaction->created_at }} · {{ $transaction->tnx }}</small></div><div class="cp-history-value"><strong class="{{ $isCredit ? 'is-credit' : 'is-debit' }}">{{ $isCredit ? '+' : '−' }}{{ number_format((float) $transaction->amount, 2) }} {{ $transaction->currency ?? '' }}</strong><small>{{ ucfirst((string) $status) }}</small></div></article>
        @empty
            <div class="cp-portfolio-empty"><p>{{ __('No transactions match these filters.') }}</p><a href="{{ route('user.deposit.methods') }}">{{ __('Make a deposit') }}</a></div>
        @endforelse
    </section>
    <div class="cp-pagination">{{ $transactions->links() }}</div>
</div>
@endsection
