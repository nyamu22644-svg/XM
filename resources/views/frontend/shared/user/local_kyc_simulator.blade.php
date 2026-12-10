@if(app()->environment('local'))
    <section class="card mt-5 border border-amber-300 dark:border-amber-700">
        <div class="card-body p-5">
            <h4 class="text-lg font-semibold text-slate-900 dark:text-white">{{ __('Local development KYC test') }}</h4>
            <p class="mt-2 text-sm text-amber-800 dark:text-amber-200">
                {{ __('Development only: this simulates verification for your signed-in local account. No identity or documents are checked, and it does not verify you outside this local environment. The Real option uses the local terminal ledger; it is not connected to a live broker.') }}
            </p>
            @if(session('local_kyc_simulation'))
                <p class="mt-3 text-sm text-emerald-700 dark:text-emerald-300" role="status">{{ session('local_kyc_simulation') }}</p>
            @endif
            <div class="mt-4 flex flex-wrap gap-3">
                <form method="POST" action="{{ route('user.kyc.local-simulate') }}">
                    @csrf
                    <input type="hidden" name="level" value="1">
                    <button class="btn btn-primary" type="submit">{{ __('Complete Level 1 for Demo testing') }}</button>
                </form>
                <form method="POST" action="{{ route('user.kyc.local-simulate') }}">
                    @csrf
                    <input type="hidden" name="level" value="2">
                    <button class="btn btn-dark" type="submit">{{ __('Complete Level 2 for Real-flow testing') }}</button>
                </form>
            </div>
        </div>
    </section>
@endif
