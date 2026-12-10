@extends('customer_portal.layouts.user')

@section('title', __('Personal Information'))
@section('body_class', 'cp-settings-body')

@push('styles')
    <link rel="stylesheet" href="{{ asset('customer-portal/settings.css') }}">
@endpush

@section('content')
    <div class="cp-settings-screen">
        <header class="cp-settings-topbar">
            <a href="{{ route('user.setting.show') }}" aria-label="{{ __('Back to Settings') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6M9 12h12"/></svg>
            </a>
            <a href="{{ route('user.dashboard') }}" aria-label="{{ __('Close personal information') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 5 14 14M19 5 5 19"/></svg>
            </a>
        </header>

        <h1 class="cp-settings-page-title">{{ __('Personal Information') }}</h1>

        <nav class="cp-settings-list cp-personal-information-list" aria-label="{{ __('Personal information settings') }}">
            <a href="{{ route('user.setting.personal-details') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="2.5" width="18" height="19" rx="2"/><circle cx="12" cy="9" r="3.2"/><path d="M6.5 19a5.5 5.5 0 0 1 11 0"/></svg>
                <span>{{ __('Personal Details') }}</span>
                <svg class="cp-settings-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
            </a>
            <div class="cp-settings-list-item">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9h16v12H4zM3 9c0-2 2-3 4-2l5 2 5-2c2-1 4 0 4 2M8 5a2 2 0 1 1 4 0v4m4-4a2 2 0 1 1 4 0v4"/></svg>
                <span>{{ __('Tax Information') }}</span>
                <svg class="cp-settings-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
            </div>
            <div class="cp-settings-list-item">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="m7 15 4-4 3 3 4-6m-4 0h4v4"/></svg>
                <span>{{ __('Financial Information') }}</span>
                <svg class="cp-settings-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
            </div>
            <div class="cp-settings-list-item">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m6-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm7-3a4 4 0 0 1 0 7m3 6v-2a4 4 0 0 0-3-3.9"/></svg>
                <span>{{ __('Social Profile') }}</span>
                <svg class="cp-settings-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
            </div>
        </nav>
    </div>
@endsection
