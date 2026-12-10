@extends('customer_portal.layouts.user')

@section('title', __('Personal Details'))
@section('body_class', 'cp-settings-body')

@push('styles')
    <link rel="stylesheet" href="{{ asset('customer-portal/settings.css') }}">
@endpush

@section('content')
    @php
        $initials = strtoupper(
            mb_substr($user->first_name ?: $user->email, 0, 1)
            . ($user->last_name ? mb_substr($user->last_name, 0, 1) : '')
        );
        $birthDate = $user->date_of_birth
            ? \Illuminate\Support\Carbon::parse($user->date_of_birth)->format('d/m/Y')
            : '';
        $address = collect([$user->address, $user->city, $user->country])
            ->filter(fn ($part) => filled($part))
            ->implode(', ');
    @endphp

    <div class="cp-settings-screen cp-personal-details-screen">
        <header class="cp-settings-topbar cp-settings-topbar-centered">
            <a href="{{ route('user.setting.personal-information') }}" aria-label="{{ __('Back to Personal Information') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6M9 12h12"/></svg>
            </a>
            <h1>{{ __('Personal Details') }}</h1>
            <a href="{{ route('user.dashboard') }}" aria-label="{{ __('Close personal details') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 5 14 14M19 5 5 19"/></svg>
            </a>
        </header>

        <div class="cp-personal-details-avatar" aria-label="{{ __('Profile initials') }} {{ $initials }}">
            <svg viewBox="0 0 120 120" aria-hidden="true">
                <circle cx="60" cy="60" r="56" fill="none" stroke="#77c2f8" stroke-dasharray="315 37" stroke-linecap="round" stroke-width="2.5" transform="rotate(-78 60 60)"/>
                <circle cx="60" cy="60" r="50" fill="#70bbef" stroke="#10182b" stroke-width="4"/>
            </svg>
            <span>{{ $initials }}</span>
        </div>

        <section class="cp-personal-details-section" aria-labelledby="cp-personal-info-heading">
            <h2 id="cp-personal-info-heading">{{ __('Personal Information') }}</h2>
            <div class="cp-personal-details-card">
                <div class="cp-personal-detail-row">
                    <span>{{ __('Full name') }}</span>
                    <strong class="cp-personal-detail-name">{{ $user->full_name }}</strong>
                </div>
                <div class="cp-personal-detail-row">
                    <span>{{ __('Date of Birth') }}</span>
                    <strong>{{ $birthDate }}</strong>
                </div>
                <div class="cp-personal-detail-row">
                    <span>{{ __('Address') }}</span>
                    <strong>{{ $address }}</strong>
                </div>
                <div class="cp-personal-detail-row">
                    <span>{{ __('Country') }}</span>
                    <strong>{{ $user->country }}</strong>
                </div>
            </div>
        </section>

        <section class="cp-personal-details-section" aria-labelledby="cp-contact-info-heading">
            <h2 id="cp-contact-info-heading">{{ __('Contact Information') }}</h2>
            <div class="cp-personal-details-card cp-contact-details-card">
                <div class="cp-personal-detail-row">
                    <span>{{ __('Email') }}</span>
                    <strong>{{ $user->email }}</strong>
                </div>
                <div class="cp-personal-detail-row cp-phone-detail-row">
                    <div>
                        <span>{{ __('Phone Number') }}</span>
                        <strong>{{ $user->phone }}</strong>
                    </div>
                    @if($user->phone_verified_at)
                        <span class="cp-personal-verified">{{ __('Verified') }}</span>
                    @endif
                </div>
            </div>
        </section>

        <section class="cp-personal-details-card cp-profile-id-card" aria-label="{{ __('Profile ID') }}">
            <div class="cp-personal-detail-row">
                <span>{{ __('Profile ID') }}</span>
                <div class="cp-profile-id-value">
                    <strong>{{ $user->id }}</strong>
                    <button type="button" data-profile-id-copy="{{ $user->id }}" aria-label="{{ __('Copy profile ID') }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="8" y="8" width="13" height="13" rx="2"/><path d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3"/></svg>
                    </button>
                </div>
            </div>
        </section>
        <span class="cp-visually-hidden" data-profile-id-copy-status role="status" aria-live="polite"></span>
    </div>
@endsection

@push('scripts')
    <script>
        document.querySelector('[data-profile-id-copy]')?.addEventListener('click', async (event) => {
            const button = event.currentTarget;
            const status = document.querySelector('[data-profile-id-copy-status]');

            if (!navigator.clipboard?.writeText) {
                status.textContent = @json(__('Unable to copy profile ID.'));
                return;
            }

            try {
                await navigator.clipboard.writeText(button.dataset.profileIdCopy);
                status.textContent = @json(__('Profile ID copied.'));
            } catch (error) {
                status.textContent = @json(__('Unable to copy profile ID.'));
                console.error('Profile ID copy failed.', error);
            }
        });
    </script>
@endpush
