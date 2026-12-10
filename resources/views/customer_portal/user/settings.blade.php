@extends('customer_portal.layouts.user')

@section('title', __('Settings'))
@section('body_class', 'cp-settings-body')

@push('styles')
    <link rel="stylesheet" href="{{ asset('customer-portal/settings.css') }}">
@endpush

@section('content')
    <div class="cp-settings-screen">
        <header class="cp-settings-topbar">
            <a href="{{ route('user.setting.profile') }}" aria-label="{{ __('Back to My Profile') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6M9 12h12"/></svg>
            </a>
            <a href="{{ route('user.dashboard') }}" aria-label="{{ __('Close settings') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 5 14 14M19 5 5 19"/></svg>
            </a>
        </header>

        <h1 class="cp-settings-page-title">{{ __('Settings') }}</h1>

        <section class="cp-settings-section" aria-labelledby="cp-settings-profile-heading">
            <h2 id="cp-settings-profile-heading">{{ __('Profile') }}</h2>
            <nav class="cp-settings-list" aria-label="{{ __('Profile settings') }}">
                <a href="{{ route('user.setting.personal-information') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="2.5" width="18" height="19" rx="2"/><circle cx="12" cy="9" r="3.2"/><path d="M6.5 19a5.5 5.5 0 0 1 11 0"/></svg>
                    <span>{{ __('Personal Information') }}</span>
                    <svg class="cp-settings-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
                </a>
                <a href="{{ route('user.kyc') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 2h8l6 6v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2Z"/><path d="M14 2v6h6"/></svg>
                    <span>{{ __('Documents') }}</span>
                    <svg class="cp-settings-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
                </a>
                <a href="{{ route('user.setting.security') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="12" rx="3"/><path d="M7 10V7a5 5 0 0 1 10 0v3"/></svg>
                    <span>{{ __('Security') }}</span>
                    <svg class="cp-settings-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
                </a>
                <a href="{{ route('user.trading-accounts.index') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 8h17m-3-3 3 3-3 3M21 16H4m3-3-3 3 3 3"/></svg>
                    <span>{{ __('Islamic Account') }}</span>
                    <svg class="cp-settings-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
                </a>
            </nav>
        </section>

        <section class="cp-settings-section" aria-labelledby="cp-settings-preferences-heading">
            <h2 id="cp-settings-preferences-heading">{{ __('Preferences') }}</h2>
            <nav class="cp-settings-list" aria-label="{{ __('Preferences') }}">
                <a href="{{ route('user.notification.all') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12h4"/></svg>
                    <span>{{ __('Notifications') }}</span>
                    <svg class="cp-settings-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
                </a>
                <a href="{{ route('user.setting.preference') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                    <span>{{ __('Appearance') }}</span>
                    <svg class="cp-settings-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
                </a>
                <a href="{{ route('user.setting.preference') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3a9 9 0 0 0-6.8 14.9M12 6a6 6 0 0 0-4.5 9.9M12 9a3 3 0 0 0-2.2 5M12 3a9 9 0 0 1 6.8 14.9M12 6a6 6 0 0 1 4.5 9.9M12 9a3 3 0 0 1 2.2 5M9.5 21c1.5-2 2.5-4 2.5-7m2.5 7C13 19 12 17 12 14"/></svg>
                    <span>{{ __('Haptics') }}</span>
                    <svg class="cp-settings-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
                </a>
                <a href="{{ route('user.setting.preference') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M2 12h20m-10-10a15 15 0 0 1 0 20m0-20a15 15 0 0 0 0 20"/></svg>
                    <span>{{ __('Language') }}</span>
                    <svg class="cp-settings-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
                </a>
            </nav>
        </section>
    </div>
@endsection
