<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-slate-900 dark:text-white">{{ __('Trading Terminal Accounts') }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ __('Create and manage accounts for our own trading terminal.') }}</p>
        </div>
        @if($terminalUrl)
            <a href="{{ $terminalUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-dark inline-flex items-center">
                {{ __('Open Terminal') }}
            </a>
        @endif
    </div>

    @if(session('success'))
        <div class="rounded-md border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800" role="status">
            {{ session('success') }}
        </div>
    @endif
    @if($errors->has('account') || $errors->has('schema_id'))
        <div class="rounded-md border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
            {{ $errors->first('account') ?: $errors->first('schema_id') }}
        </div>
    @endif
    @if(session('trading_funding_warning'))
        <div class="rounded-md border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="alert">
            {{ session('trading_funding_warning') }}
        </div>
    @endif
    @if(session('trading_credentials'))
        <section class="rounded-lg border border-emerald-200 bg-emerald-50 p-5 text-emerald-950" role="alert">
            <h3 class="font-semibold">{{ __('Account created — save your login now') }}</h3>
            <p class="mt-1 text-sm">{{ __('The password is shown only once and is not stored in your CRM profile.') }}</p>
            <dl class="mt-4 grid gap-3 sm:grid-cols-3">
                <div><dt class="text-xs uppercase tracking-wide">{{ __('Environment') }}</dt><dd class="mt-1 font-semibold">{{ session('trading_credentials.environment') }}</dd></div>
                <div><dt class="text-xs uppercase tracking-wide">{{ __('Account number') }}</dt><dd class="mt-1 select-all font-mono font-semibold">{{ session('trading_credentials.accountNumber') }}</dd></div>
                <div><dt class="text-xs uppercase tracking-wide">{{ __('Trading password') }}</dt><dd class="mt-1 select-all font-mono font-semibold">{{ session('trading_credentials.password') }}</dd></div>
            </dl>
            @if($terminalUrl)
                <a class="btn btn-dark mt-4 inline-flex" href="{{ $terminalUrl }}" target="_blank" rel="noopener noreferrer">{{ __('Connect to Terminal') }}</a>
            @endif
        </section>
    @elseif(session('trading_credentials_notice'))
        <div class="rounded-md border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="alert">
            {{ session('trading_credentials_notice') }}
        </div>
    @endif

    <section class="card">
        <div class="card-header">
            <h3 class="card-title">{{ __('Open a trading account') }}</h3>
        </div>
        <div class="card-body p-6">
            @if($schemas->isEmpty())
                <p class="text-sm text-slate-600 dark:text-slate-300">
                    {{ __('No account types are currently configured for the trading terminal. Please contact support.') }}
                </p>
            @else
                <div class="grid gap-4 lg:grid-cols-2">
                    @foreach($schemas as $schema)
                        <form method="POST" action="{{ route('user.trading-accounts.store') }}" class="rounded-md border border-slate-200 p-4 dark:border-slate-700">
                            @csrf
                            <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                            <input type="hidden" name="schema_id" value="{{ $schema->id }}">
                            <h4 class="mb-3 font-semibold text-slate-900 dark:text-white">{{ $schema->title }}</h4>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="input-area">
                                    <label class="form-label" for="terminal-environment-{{ $schema->id }}">{{ __('Environment') }}</label>
                                    <select id="terminal-environment-{{ $schema->id }}" name="environment" class="form-control" required>
                                        @if($schema->trading_demo_group_code)
                                            <option value="DEMO">{{ __('Demo — virtual funds') }}</option>
                                        @endif
                                        @if($schema->trading_real_group_code)
                                            <option value="REAL">{{ __('Real') }}</option>
                                        @endif
                                    </select>
                                </div>
                                <div class="input-area">
                                    <label class="form-label" for="terminal-leverage-{{ $schema->id }}">{{ __('Leverage') }}</label>
                                    <select id="terminal-leverage-{{ $schema->id }}" name="leverage" class="form-control" required>
                                        @foreach(array_map('trim', explode(',', (string) $schema->leverage)) as $leverage)
                                            <option value="{{ $leverage }}">{{ $leverage }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="input-area sm:col-span-2">
                                    <label class="form-label" for="terminal-account-name-{{ $schema->id }}">{{ __('Account name') }}</label>
                                    <input id="terminal-account-name-{{ $schema->id }}" name="account_name" class="form-control" maxlength="80" required value="{{ old('account_name') }}">
                                </div>
                            </div>
                            <p class="my-3 text-xs text-slate-500">{{ __('The account number and generated trading password will be shown after creation. They are separate from your CRM password.') }}</p>
                            <button class="btn btn-dark" type="submit">{{ __('Create Trading Account') }}</button>
                        </form>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="card">
        <div class="card-header">
            <h3 class="card-title">{{ __('Your trading accounts') }}</h3>
        </div>
        <div class="card-body p-0">
            @forelse($accounts as $account)
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-4 last:border-b-0 dark:border-slate-700">
                    <div>
                        <strong class="block text-slate-900 dark:text-white">{{ $account->account_name }}</strong>
                        <span class="text-sm text-slate-500">{{ strtoupper($account->trading_environment) }} · {{ $account->schema->title ?? __('Account type') }} · {{ $account->currency }} · 1:{{ $account->leverage }}</span>
                    </div>
                    <div class="text-right">
                        <strong class="block font-mono">{{ $account->trading_account_number }}</strong>
                        <span class="text-xs text-slate-500">{{ ucfirst(strtolower($account->trading_platform_status ?? $account->status)) }}</span>
                    </div>
                    <form method="POST" action="{{ route('user.trading-accounts.reset-password', $account->id) }}">
                        @csrf
                        <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                        <button class="btn btn-sm btn-outline-dark" type="submit">{{ __('Reset trading password') }}</button>
                    </form>
                </div>
            @empty
                <p class="p-5 text-sm text-slate-500">{{ __('You have not created a trading terminal account yet.') }}</p>
            @endforelse
        </div>
    </section>
</div>
