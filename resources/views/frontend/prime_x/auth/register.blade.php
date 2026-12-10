@extends('frontend::layouts.auth')

@section('title', __('Register'))
@section('auth_page_class', 'xm-auth-layout xm-auth-register')

@push('auth_custom_style')
    <link rel="stylesheet" href="{{ asset('customer-portal/auth.css') }}">
@endpush

@section('content')
    @php
        $invite = request()->query('invite');
        if ($invite) {
            \Cookie::queue('invite', $invite, 60);
        } elseif (\Cookie::has('invite')) {
            \Cookie::queue(\Cookie::forget('invite'));
        }
        $inviteCode = $invite ?? \Cookie::get('invite');
        $countries = collect(getCountries());
        $countryValue = old('country', $location->name.':'.$location->dial_code);
        $selectedCountry = $countries->first(function ($country) use ($countryValue) {
            return $country['name'].':'.$country['dial_code'] === $countryValue;
        }) ?? $countries->first();
        $countryValue = $selectedCountry ? $selectedCountry['name'].':'.$selectedCountry['dial_code'] : '';
        $countryCode = $selectedCountry['code'] ?? '';
        $flag = '';
        if (preg_match('/^[A-Z]{2}$/', strtoupper((string) $countryCode))) {
            $code = strtoupper((string) $countryCode);
            $flag = mb_chr(0x1F1E6 + ord($code[0]) - 65, 'UTF-8').mb_chr(0x1F1E6 + ord($code[1]) - 65, 'UTF-8');
        }
        $authLanguages = \App\Models\Language::where('status', true)->get();
        $privacyLink = document_link_by_slug('privacy_policy');
        $agreementLink = document_link_by_slug('client_agreement');
        $cookiePolicyLink = document_link_by_slug('cookies_policy');
        $vulnerabilityPolicyLink = document_link_by_slug('vulnerability_policy');
        $riskDisclosureUrl = setting('risk_disclosure_link', 'document_links');
    @endphp

    <main class="xm-auth-screen xm-register-screen">
        <section class="xm-auth-card xm-register-card">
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

            @if($registrationBanner)
                @php($registrationBannerLink = $registrationBanner->button_link ?: $registrationBanner->primary_link)
                @if($registrationBannerLink)
                    <a class="xm-register-promo" href="{{ $registrationBannerLink }}">
                @else
                    <div class="xm-register-promo">
                @endif
                    <span>
                        <strong>{{ $registrationBanner->title }}</strong>
                        @if($registrationBanner->subtitle)
                            <span>{{ $registrationBanner->subtitle }}</span>
                        @endif
                    </span>
                @if($registrationBannerLink)
                    </a>
                @else
                    </div>
                @endif
            @endif

            <h1 class="xm-auth-title">{{ __('Let’s get you registered!') }}</h1>
            <p class="xm-auth-switch">{{ __('Already have an account?') }} <a href="{{ route('login') }}">{{ __('Login') }}</a></p>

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

            <form method="POST" action="{{ route('register') }}" class="xm-auth-form xm-register-form" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="schema" value="{{ request('schema') ?? old('schema') }}">

                <label class="xm-auth-country">
                    <span class="xm-auth-country-flag" id="xm-country-flag" aria-hidden="true">{{ $flag }}</span>
                    <span class="xm-auth-country-copy">
                        <span>{{ __('Country of residence') }}</span>
                        <select name="country" id="xm-country-select" autocomplete="country-name" required>
                            @foreach($countries as $country)
                                @php($countryValueOption = $country['name'].':'.$country['dial_code'])
                                <option value="{{ $countryValueOption }}" data-country-code="{{ $country['code'] }}" @selected($countryValue === $countryValueOption)>{{ $country['name'] }}</option>
                            @endforeach
                        </select>
                    </span>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5"/></svg>
                </label>

                <label class="xm-auth-field">
                    <span class="sr-only">{{ __('Email') }}</span>
                    <input type="email" name="email" value="{{ old('email') }}" placeholder="{{ __('Email') }}" autocomplete="email" required>
                </label>

                <label class="xm-auth-field xm-auth-password-field">
                    <span class="sr-only">{{ __('Password') }}</span>
                    <input type="password" name="password" id="register-password" placeholder="{{ __('Password') }}" autocomplete="new-password" required>
                    <button class="toggle-password xm-password-toggle" type="button" data-toggle="#register-password" aria-label="{{ __('Show password') }}">
                        <iconify-icon icon="heroicons:eye-slash"></iconify-icon>
                    </button>
                </label>

                @if($googleReCaptcha)
                    <div class="g-recaptcha" data-sitekey="{{ json_decode($googleReCaptcha->data, true)['google_recaptcha_key'] }}"></div>
                @elseif($cloudflareTurnstile)
                    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" defer></script>
                    <div class="cf-turnstile" data-sitekey="{{ $siteKey }}" data-theme="light"></div>
                @endif

                @php($inviteExpanded = $inviteCode || old('invite'))
                <div class="xm-referral">
                    <span>{{ __('Have a partner or referral code?') }}</span>
                    <button type="button" class="xm-referral-toggle" aria-expanded="{{ $inviteExpanded ? 'true' : 'false' }}" aria-controls="xm-referral-input">
                        {{ __('Enter here') }}
                    </button>
                    <input id="xm-referral-input" class="{{ $inviteExpanded ? '' : 'is-hidden' }}" type="text" name="invite" value="{{ old('invite', $inviteCode) }}" placeholder="{{ __('Referral code') }}">
                </div>

                <label class="xm-auth-consent xm-marketing-consent">
                    <input type="checkbox" name="marketing_consent" value="1" @checked(old('marketing_consent'))>
                    <span>{{ __('I consent to receiving marketing communications and to the use of my data for marketing optimization and ad personalization purposes. My consent may be withdrawn at any time.') }}</span>
                </label>

                <label class="xm-auth-consent xm-legal-consent">
                    <input type="checkbox" name="i_agree" value="yes" required>
                    <span>
                        {{ __('I have read and agree to the') }}
                        <a href="{{ $agreementLink?->link ?: url('/terms-and-conditions') }}" target="_blank" rel="noopener">{{ __('Legal Documents') }}</a>
                        {{ __('and') }}
                        <a href="{{ $privacyLink?->link ?: url('/privacy-policy') }}" target="_blank" rel="noopener">{{ __('Privacy Policy') }}</a>.
                    </span>
                </label>

                <button class="xm-auth-submit" type="submit" disabled>{{ __('Register') }}</button>
            </form>

            <p class="xm-register-legal">
                {{ __('By registering, I declare that I have carefully read, understood and accepted the entire text of the Company’s') }}
                <a href="{{ $agreementLink?->link ?: url('/terms-and-conditions') }}" target="_blank" rel="noopener">{{ __('Legal Documents') }}</a>
                {{ __('and') }}
                <a href="{{ $privacyLink?->link ?: url('/privacy-policy') }}" target="_blank" rel="noopener">{{ __('Privacy Policy') }}</a>.
            </p>
        </section>

        <nav class="xm-auth-footer-links" aria-label="{{ __('Legal information') }}">
            <a href="{{ $privacyLink?->link ?: url('/privacy-policy') }}">{{ __('Privacy Policy') }}</a>
            @if($cookiePolicyLink?->link)
                <a href="{{ $cookiePolicyLink->link }}">{{ __('Cookie Policy') }}</a>
            @else
                <span>{{ __('Cookie Policy') }}</span>
            @endif
            @if($vulnerabilityPolicyLink?->link)
                <a href="{{ $vulnerabilityPolicyLink->link }}">{{ __('Vulnerability Policy') }}</a>
            @else
                <span>{{ __('Vulnerability Policy') }}</span>
            @endif
            <a href="{{ $agreementLink?->link ?: url('/terms-and-conditions') }}">{{ __('Legal Documents') }}</a>
        </nav>

        <footer class="xm-auth-legal-footer">
            <p>{{ __('XM Global Limited is regulated by the Financial Services Commission (FSC) of Belize under the Securities Industry Act 2021 (license number 8557558).') }}</p>
        </footer>

        <aside class="xm-risk-warning" role="note">
            <p>
                <strong>{{ __('Risk Warning:') }}</strong>
                {{ __('Your capital is at risk. Leveraged products may not be suitable for everyone. Please consider our') }}
                @if($riskDisclosureUrl)
                    <a href="{{ $riskDisclosureUrl }}" target="_blank" rel="noopener">{{ __('Risk Disclosure') }}</a>.
                @else
                    {{ __('Risk Disclosure') }}.
                @endif
            </p>
            <button type="button" class="xm-risk-dismiss" aria-label="{{ __('Dismiss risk warning') }}">×</button>
        </aside>
    </main>
@endsection

@section('script')
    @if($googleReCaptcha)
        <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    @endif
    <script>
        (function () {
            const referralToggle = document.querySelector('.xm-referral-toggle');
            const referralInput = document.getElementById('xm-referral-input');
            if (referralToggle && referralInput) {
                referralToggle.addEventListener('click', () => {
                    const isHidden = referralInput.classList.toggle('is-hidden');
                    referralToggle.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
                    if (!isHidden) referralInput.focus();
                });
            }

            const countrySelect = document.getElementById('xm-country-select');
            const countryFlag = document.getElementById('xm-country-flag');
            function renderCountryFlag() {
                if (!countrySelect || !countryFlag) return;
                const countryCode = countrySelect.selectedOptions[0].dataset.countryCode || '';
                if (!/^[A-Z]{2}$/i.test(countryCode)) {
                    countryFlag.textContent = '';
                    return;
                }
                const upperCode = countryCode.toUpperCase();
                countryFlag.textContent = String.fromCodePoint(
                    0x1F1E6 + upperCode.charCodeAt(0) - 65,
                    0x1F1E6 + upperCode.charCodeAt(1) - 65
                );
            }
            if (countrySelect) {
                countrySelect.addEventListener('change', renderCountryFlag);
                renderCountryFlag();
            }

            const registrationForm = document.querySelector('.xm-register-form');
            const registrationSubmit = registrationForm && registrationForm.querySelector('.xm-auth-submit');
            if (registrationForm && registrationSubmit) {
                const requiredFields = Array.from(registrationForm.querySelectorAll('[required]'));
                const updateSubmitState = () => {
                    registrationSubmit.disabled = requiredFields.some((field) => {
                        if (field.type === 'checkbox') return !field.checked;
                        return !field.checkValidity();
                    });
                };
                registrationForm.addEventListener('input', updateSubmitState);
                registrationForm.addEventListener('change', updateSubmitState);
                updateSubmitState();
            }

            const warning = document.querySelector('.xm-risk-warning');
            const dismiss = document.querySelector('.xm-risk-dismiss');
            if (warning && dismiss) dismiss.addEventListener('click', () => warning.remove());
        })();
    </script>
@endsection
