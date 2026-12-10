@extends('customer_portal.layouts.user')

@section('title', __('My Profile'))
@section('body_class', 'cp-profile-body')

@push('styles')
    <link rel="stylesheet" href="{{ asset('customer-portal/profile.css') }}">
@endpush

@section('content')
    @php
        $profileInitials = strtoupper(
            mb_substr($user->first_name ?: $user->email, 0, 1)
            . ($user->last_name ? mb_substr($user->last_name, 0, 1) : '')
        );
        $isVerified = $user->kyc >= \App\Enums\KYCStatus::Level2->value;
        $rankName = $rank?->ranking_name ?: $rank?->ranking;
    @endphp

    <main class="cp-profile-page">
        <header class="cp-profile-header">
            <h1>{{ __('My Profile') }}</h1>
            <div class="cp-profile-header-actions">
                <a href="{{ route('user.ticket.index') }}" aria-label="{{ __('Support') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 13v-2a8 8 0 0 1 16 0v2m-16 0v4a2 2 0 0 0 2 2h2v-7H6a2 2 0 0 0-2 2Zm16 0v4a2 2 0 0 1-2 2h-2v-7h2a2 2 0 0 1 2 2Zm-8 7h3"/></svg>
                </a>
                <a href="{{ route('user.dashboard') }}" aria-label="{{ __('Close profile') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 5 14 14M19 5 5 19"/></svg>
                </a>
            </div>
        </header>

        <section class="cp-profile-identity" aria-label="{{ __('Profile information') }}">
            <span class="cp-profile-avatar">{{ $profileInitials }}</span>
            <div class="cp-profile-identity-copy">
                <p>{{ __('Hey,') }} <strong>{{ $user->full_name }}</strong></p>
                <span>{{ $user->email }}</span>
            </div>
        </section>

        <section class="cp-profile-rank" aria-label="{{ __('Trading volume and level') }}">
            <div class="cp-profile-rank-head">
                <div>
                    <span class="cp-profile-label">{{ __('Level') }}</span>
                    <strong>{{ $rankName }}</strong>
                </div>
                <div class="cp-profile-volume">
                    <span class="cp-profile-label">{{ __('Trading Volume') }}</span>
                    <strong>$0 <span>/ $1,000,000</span></strong>
                </div>
            </div>
            <div class="cp-profile-rank-progress">
                <span class="cp-profile-medal cp-profile-medal--{{ \Illuminate\Support\Str::slug($rankName ?: 'bronze') }}" role="img" aria-label="{{ $rankName }}">
                    <svg viewBox="0 0 42 42" aria-hidden="true">
                        <path class="cp-medal-ribbon" d="m11 24-2 17 11-6 10 6-2-17z"/>
                        <path class="cp-medal-shield" d="m21 1 4.7 4.2 6.3-.4 2.4 5.8 5.2 3.7-1.6 6.1 1.6 6.1-5.2 3.7-2.4 5.8-6.3-.4L21 40l-4.7-4.2-6.3.4-2.4-5.8-5.2-3.7L4 20.6 2.4 14.5l5.2-3.7L10 5l6.3.4z"/>
                        <path class="cp-medal-star" d="m21 8 3.1 6.3 7 1-5 4.9 1.2 7-6.3-3.3-6.3 3.3 1.2-7-5-4.9 7-1z"/>
                    </svg>
                </span>
                <span class="cp-profile-progress-track" aria-hidden="true"><i></i></span>
                @if($nextRank)
                    @php($nextRankName = $nextRank->ranking_name ?: $nextRank->ranking)
                    <span class="cp-profile-medal cp-profile-medal--{{ \Illuminate\Support\Str::slug($nextRankName) }}" role="img" aria-label="{{ $nextRankName }}">
                        <svg viewBox="0 0 42 42" aria-hidden="true">
                            <path class="cp-medal-ribbon" d="m11 24-2 17 11-6 10 6-2-17z"/>
                            <path class="cp-medal-shield" d="m21 1 4.7 4.2 6.3-.4 2.4 5.8 5.2 3.7-1.6 6.1 1.6 6.1-5.2 3.7-2.4 5.8-6.3-.4L21 40l-4.7-4.2-6.3.4-2.4-5.8-5.2-3.7L4 20.6 2.4 14.5l5.2-3.7L10 5l6.3.4z"/>
                            <path class="cp-medal-star" d="m21 8 3.1 6.3 7 1-5 4.9 1.2 7-6.3-3.3-6.3 3.3 1.2-7-5-4.9 7-1z"/>
                        </svg>
                    </span>
                @endif
            </div>
        </section>

        <div class="cp-profile-divider" aria-hidden="true"></div>

        <a class="cp-profile-verification" href="{{ route('user.kyc') }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="3" width="16" height="18" rx="2"/><circle cx="12" cy="9" r="3"/><path d="M7.5 18a4.5 4.5 0 0 1 9 0"/></svg>
            <span>{{ __('Verification') }}</span>
            <strong class="{{ $isVerified ? 'is-verified' : 'is-unverified' }}">{{ $isVerified ? __('Verified') : __('Not Verified') }}</strong>
        </a>

        <div class="cp-profile-divider" aria-hidden="true"></div>

        <nav class="cp-profile-menu" aria-label="{{ __('Profile menu') }}">
            <a href="{{ route('user.setting.show') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h10m4 0h2M4 17h2m4 0h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/></svg>
                <span>{{ __('Settings') }}</span>
                <svg class="cp-profile-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
            </a>
            <a href="{{ route('user.agreements') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v18m-8-4h16M4 6h16M7 6l-3 7h6L7 6Zm10 0-3 7h6l-3-7Zm-5 15h-5m5 0h5"/></svg>
                <span>{{ __('Legal') }}</span>
                <svg class="cp-profile-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
            </a>
            <a href="{{ route('user.ticket.index') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4"/><path d="m5.6 5.6 3.6 3.6m5.6 5.6 3.6 3.6m0-12.8-3.6 3.6m-5.6 5.6-3.6 3.6"/></svg>
                <span>{{ __('Support') }}</span>
                <svg class="cp-profile-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
            </a>
        </nav>

        <form class="cp-profile-signout" method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5m5 5H3m9-9h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/></svg>
                <span>{{ __('Sign Out') }}</span>
            </button>
        </form>

        <a class="cp-profile-feedback" href="{{ route('user.ticket.new') }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 18h6m-5 4h4m-2-21a7 7 0 0 0-4 12.7c.8.6 1 1.3 1 2.3h6c0-1 .2-1.7 1-2.3A7 7 0 0 0 12 1Z"/></svg>
            <span>{{ __('Suggest new features or share your opinion') }}</span>
            <svg class="cp-profile-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
        </a>
    </main>
@endsection
