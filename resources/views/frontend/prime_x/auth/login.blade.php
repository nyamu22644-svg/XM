@extends('frontend::layouts.auth')

@section('title', __('Login'))
@section('auth_page_class', 'xm-auth-layout xm-auth-login')

@push('auth_custom_style')
    <link rel="stylesheet" href="{{ asset('customer-portal/auth.css') }}">
@endpush

@section('content')
    @php($authLanguages = \App\Models\Language::where('status', true)->get())
    <main class="xm-auth-screen">
        <section class="xm-auth-card xm-login-card">
            <header class="xm-auth-header">
                <button class="xm-auth-back" type="button" onclick="window.history.back()" aria-label="{{ __('Back') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m7-7-7 7 7 7"/></svg>
                </button>
                <a class="xm-auth-logo" href="{{ route('home') }}" aria-label="{{ setting('site_title', 'global') }}">
                    <img src="{{ getFilteredPath(setting('site_logo', 'global'), 'fallback/branding/desktop-logo.png') }}" alt="{{ setting('site_title', 'global') }}">
                </a>
                <div class="xm-auth-tools">
                    <a class="xm-auth-tool" href="{{ route('page', ['page' => 'contact']) }}" aria-label="{{ __('Contact support') }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 13v-2a8 8 0 0 1 16 0v2m-16 0v4a2 2 0 0 0 2 2h2v-7H6a2 2 0 0 0-2 2Zm16 0v4a2 2 0 0 1-2 2h-2v-7h2a2 2 0 0 1 2 2Zm-8 7h3"/></svg>
                    </a>
                    <label class="xm-auth-language" aria-label="{{ __('Language') }}">
                        <span class="xm-auth-language-current" aria-hidden="true">
                            @if(app()->getLocale() === 'en')
                                <svg viewBox="0 0 60 60"><circle cx="30" cy="30" r="29" fill="#164780"/><path d="M8 9 51 51M52 9 9 51" stroke="#fff" stroke-width="11"/><path d="M8 9 51 51M52 9 9 51" stroke="#cf142b" stroke-width="4"/><path d="M30 2v56M2 30h56" stroke="#fff" stroke-width="17"/><path d="M30 2v56M2 30h56" stroke="#cf142b" stroke-width="8"/></svg>
                            @else
                                {{ strtoupper(substr(app()->getLocale(), 0, 2)) }}
                            @endif
                        </span>
                        <select onchange="window.location.href=this.value" aria-label="{{ __('Select language') }}">
                            @foreach($authLanguages as $language)
                                <option value="{{ route('language-update', ['name' => $language->locale]) }}" @selected(app()->getLocale() === $language->locale)>{{ $language->name }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
            </header>

            <h1 class="xm-auth-title">{{ __('Login') }}</h1>
            <p class="xm-auth-switch">{{ __('New to XM?') }} <a href="{{ route('register') }}">{{ __('Open an account') }}</a></p>

            @if($errors->any())
                <div class="xm-auth-errors" role="alert">
                    @foreach($errors->all() as $error)
                        <p>{{ __($error) }}</p>
                    @endforeach
                </div>
            @endif
            @if(session('error'))
                <div class="xm-auth-errors" role="alert">{{ __(session('error')) }}</div>
            @endif
            @if(session('success'))
                <div class="xm-auth-success" role="status">{{ __(session('success')) }}</div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="xm-auth-form">
                @csrf
                <label class="xm-auth-field">
                    <span class="sr-only">{{ __('Email') }}</span>
                    <input type="text" name="email" value="{{ old('email') }}" placeholder="{{ __('Email') }}" autocomplete="username" required>
                </label>
                <label class="xm-auth-field xm-auth-password-field">
                    <span class="sr-only">{{ __('Password') }}</span>
                    <input type="password" name="password" id="login-password" placeholder="{{ __('Password') }}" autocomplete="current-password" required>
                    <button class="toggle-password xm-password-toggle" type="button" data-toggle="#login-password" aria-label="{{ __('Show password') }}">
                        <iconify-icon icon="heroicons:eye-slash"></iconify-icon>
                    </button>
                </label>

                @if($cloudflareTurnstile)
                    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" defer></script>
                    <div class="cf-turnstile" data-sitekey="{{ $siteKey }}" data-theme="dark"></div>
                @elseif($googleReCaptcha)
                    <div class="g-recaptcha" data-sitekey="{{ json_decode($googleReCaptcha->data, true)['google_recaptcha_key'] }}"></div>
                @endif

                @if(Route::has('password.request'))
                    <a class="xm-auth-forgot" href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a>
                @endif

                <button class="xm-auth-submit" type="submit">{{ __('Login') }}</button>
            </form>

            @php($socialLogins = App\Models\Social::activePlatforms())
            @if($socialLogins->isNotEmpty())
                <div class="xm-auth-divider"><span>{{ __('or login with') }}</span></div>
                <div class="xm-auth-socials">
                    @foreach($socialLogins as $socialLogin)
                        <a class="xm-auth-social" href="{{ route('social.redirect', $socialLogin->driver) }}">
                            @if(strtolower($socialLogin->driver) === 'google')
                                <span class="xm-google-mark" aria-hidden="true">G</span>
                            @endif
                            {{ $socialLogin->title }}
                        </a>
                    @endforeach
                </div>
            @endif
        </section>
    </main>
@endsection

@section('script')
    @if($googleReCaptcha)
        <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    @endif
@endsection
