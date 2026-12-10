@extends('customer_portal.layouts.user')

@section('title', __('Deposit'))

@section('content')
    <div class="cp-xm-deposit">
        <header class="cp-xm-deposit-topbar">
            <a href="{{ route('user.deposit.methods') }}" aria-label="{{ __('Back') }}">←</a>
            <a href="{{ route('user.dashboard') }}" aria-label="{{ __('Close') }}">×</a>
        </header>
        <h1>{{ __('Deposit') }}</h1>

        @if($selectedAccount)
            <form id="mpesa-deposit-form" method="post" action="{{ route('user.deposit.mpesa.initiate') }}">
                @csrf
                <section class="cp-xm-account-select">
                    <div><strong>{{ $selectedAccount->schema?->title ?: $selectedAccount->account_name ?: __('Standard') }} <em>{{ __('Real') }}</em></strong><b>{{ number_format((float) $selectedAccount->balance, 2) }} {{ strtoupper($selectedAccount->currency) }}</b><small>#{{ $selectedAccount->trading_account_number ?: $selectedAccount->login }}</small></div>
                    <span>⌄</span>
                    <select name="account" aria-label="{{ __('Trading account') }}">@foreach($accounts as $account)<option value="{{ $account->id }}" @selected($account->id === $selectedAccount->id)>{{ $account->schema?->title ?: $account->account_name ?: __('Standard') }} #{{ $account->trading_account_number ?: $account->login }}</option>@endforeach</select>
                </section>

                <div class="cp-xm-deposit-divider"></div>
                <a class="cp-xm-method-row" href="{{ route('user.deposit.methods') }}"><span class="cp-mpesa-logo"><i>M</i>-Pesa</span><span><small>{{ __('Payment Method') }}</small><strong>{{ __('M-Pesa') }}</strong></span><b>›</b></a>
                <label class="cp-xm-field"><span>{{ __('Mobile Number') }}</span><input name="phone" inputmode="tel" type="tel" required value="{{ old('phone', $phone) }}" placeholder="254115470750"></label>
                <label class="cp-xm-field"><span>{{ __('Deposit Amount (KES)') }}</span><input id="mpesa-kes-amount" inputmode="numeric" type="number" min="{{ $minimumAmount }}" max="{{ $maximumAmount }}" step="1" required placeholder=""></label>
                <p class="cp-xm-no-fee">{{ __('No fee') }}</p>
                <label class="cp-xm-field"><span>{{ __('Deposit Amount (:currency)', ['currency' => strtoupper($selectedAccount->currency)]) }}</span><input id="mpesa-credit-amount" inputmode="decimal" type="number" min="0" step="0.01" placeholder=""></label>
                <input id="mpesa-stk-amount" name="amount" type="hidden">
                <p class="cp-xm-reference">{{ __('The figure above should only be regarded as reference.') }}</p>
                <div class="cp-xm-limits"><span>{{ __('Min :amount KES', ['amount' => number_format($minimumAmount, 0)]) }}</span><span>{{ __('Max :amount KES', ['amount' => number_format($maximumAmount, 0)]) }}</span></div>
                <p class="cp-xm-info">{{ __('Important Info') }} <i>i</i></p>
                <button type="submit" class="cp-xm-deposit-submit" disabled>{{ __('Deposit') }}</button>
                <p id="mpesa-status" class="cp-payment-status" role="status" aria-live="polite"></p>
            </form>

            <div id="mpesa-confirmation" class="cp-xm-confirmation" hidden aria-hidden="true">
                <div class="cp-xm-confirmation-shade"></div>
                <section class="cp-xm-confirmation-sheet" role="dialog" aria-modal="true" aria-labelledby="mpesa-confirmation-title">
                    <span class="cp-xm-sheet-handle"></span>
                    <span class="cp-xm-confirmation-icon">i</span>
                    <h2 id="mpesa-confirmation-title">{{ __('Deposit') }} <span id="confirm-kes">0.00</span> KES (<span id="confirm-usd">0.00</span> {{ strtoupper($selectedAccount->currency) }}) {{ __('into your account :account?', ['account' => $selectedAccount->trading_account_number ?: $selectedAccount->login]) }}</h2>
                    <button id="mpesa-confirm" type="button" class="cp-xm-confirm-button">{{ __('Confirm') }}</button>
                    <button id="mpesa-cancel" type="button" class="cp-xm-cancel-button">{{ __('Cancel') }}</button>
                </section>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('mpesa-deposit-form'); if (!form) return;
    const kes = document.getElementById('mpesa-kes-amount'), credit = document.getElementById('mpesa-credit-amount'), stkAmount = document.getElementById('mpesa-stk-amount'), button = form.querySelector('button[type="submit"]'), status = document.getElementById('mpesa-status'), confirmation = document.getElementById('mpesa-confirmation'), confirm = document.getElementById('mpesa-confirm'), cancel = document.getElementById('mpesa-cancel');
    const rate = {{ json_encode((float) config('services.payhero.credit_rate')) }}, min = {{ $minimumAmount }}, max = {{ $maximumAmount }};
    const update = (source) => { const value = Number(source === 'kes' ? kes.value : credit.value); const kesAmount = source === 'kes' ? value : value * rate; const valid = rate > 0 && Number.isFinite(kesAmount) && kesAmount >= min && kesAmount <= max; if (source === 'kes') credit.value = rate > 0 && Number.isFinite(value) ? (value / rate).toFixed(2) : ''; if (source === 'usd') kes.value = rate > 0 && Number.isFinite(value) ? Math.round(kesAmount) : ''; stkAmount.value = valid ? Math.round(kesAmount) : ''; button.disabled = !valid; };
    kes.addEventListener('input', () => update('kes')); credit.addEventListener('input', () => update('usd'));
    form.addEventListener('submit', (event) => { event.preventDefault(); document.getElementById('confirm-kes').textContent = Number(kes.value).toLocaleString(undefined, {minimumFractionDigits: 2}); document.getElementById('confirm-usd').textContent = Number(credit.value).toFixed(2); confirmation.hidden = false; confirmation.setAttribute('aria-hidden', 'false'); });
    cancel.addEventListener('click', () => { confirmation.hidden = true; confirmation.setAttribute('aria-hidden', 'true'); });
    confirm.addEventListener('click', async () => { confirm.disabled = true; confirmation.hidden = true; button.disabled = true; status.textContent = '{{ __('Sending prompt...') }}'; try { const response = await fetch(form.action, { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }, body: new FormData(form) }); const body = await response.json(); if (!response.ok) throw new Error(body.message || '{{ __('Unable to start the payment.') }}'); status.textContent = body.message; const timer = window.setInterval(async () => { const update = await fetch(body.status_url, { headers: { 'Accept': 'application/json' } }); const payment = await update.json(); if (payment.status === 'success' || payment.status === 'failed' || payment.status === 'review') { window.clearInterval(timer); status.textContent = payment.status === 'success' ? '{{ __('Deposit confirmed.') }}' : '{{ __('Payment could not be confirmed.') }}'; button.disabled = false; confirm.disabled = false; } }, 5000); } catch (error) { status.textContent = error.message; button.disabled = false; confirm.disabled = false; } });
})();
</script>
@endpush
