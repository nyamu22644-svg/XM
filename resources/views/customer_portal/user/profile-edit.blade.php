@extends('customer_portal.layouts.user')

@section('title', __('My Profile'))

@section('content')
    @php
        $user = auth()->user();
        $isVerified = $user->kyc >= \App\Enums\KYCStatus::Level2->value;
        $canEditName = setting('customer_name_edit', 'customer_permission') || !$user->first_name;
        $canEditUsername = setting('customer_username_edit', 'customer_permission') || !$user->username;
        $canEditPhone = setting('customer_phone_edit', 'customer_permission') || !$user->phone;
        $canEditCountry = setting('customer_country_edit', 'customer_permission') || !$user->country;
        $canEditDob = setting('customer_dob_edit', 'customer_permission') || !$user->date_of_birth;
    @endphp
    <div class="cp-module-page cp-profile-page">
        <header class="cp-module-header"><div><h1>{{ __('My Profile') }}</h1><p>{{ __('Your personal and account settings') }}</p></div></header>
        @if($errors->any())<div class="cp-module-notice cp-module-notice-error" role="alert">{{ $errors->first() }}</div>@endif
        @if(session('success'))<div class="cp-module-notice cp-module-notice-success" role="status">{{ session('success') }}</div>@endif

        <section class="cp-profile-summary">
            <span class="cp-profile-avatar">{{ strtoupper(mb_substr($user->first_name ?: $user->email, 0, 1)) }}</span>
            <div><h2>{{ $user->full_name }}</h2><p>{{ $user->email }}</p></div>
            <span class="cp-profile-status {{ $isVerified ? 'is-verified' : '' }}">{{ $isVerified ? __('Verified') : __('Verification required') }}</span>
        </section>

        <nav class="cp-settings-links" aria-label="{{ __('Account settings') }}">
            <a class="is-active" href="{{ route('user.setting.profile') }}">{{ __('Personal details') }} <b>›</b></a>
            <a href="{{ route('user.setting.security') }}">{{ __('Security') }} <b>›</b></a>
            <a href="{{ route('user.kyc') }}">{{ __('Verification') }} <b>›</b></a>
            <a href="{{ route('user.withdraw.account.index') }}">{{ __('Withdrawal accounts') }} <b>›</b></a>
            <a href="{{ route('user.setting.preference') }}">{{ __('Preferences') }} <b>›</b></a>
        </nav>

        <form class="cp-profile-form" action="{{ route('user.setting.profile-update') }}" method="POST">
            @csrf
            <h2>{{ __('Personal details') }}</h2>
            <div class="cp-profile-fields">
                <label>{{ __('First name') }}<input name="first_name" value="{{ old('first_name', $user->first_name) }}" required @disabled(!$canEditName)></label>
                <label>{{ __('Last name') }}<input name="last_name" value="{{ old('last_name', $user->last_name) }}" required @disabled(!$canEditName)></label>
                <label>{{ __('Username') }}<input name="username" value="{{ old('username', $user->username) }}" required @disabled(!$canEditUsername)></label>
                <label>{{ __('Email') }}<input value="{{ $user->email }}" disabled></label>
                <label>{{ __('Phone') }}<input name="phone" value="{{ old('phone', $user->phone) }}" @disabled(!$canEditPhone)></label>
                <label>{{ __('Gender') }}<select name="gender" required>@foreach(['male','female','other'] as $gender)<option value="{{ $gender }}" @selected(old('gender', $user->gender ?: 'other') === $gender)>{{ ucfirst($gender) }}</option>@endforeach</select></label>
                <label>{{ __('Date of birth') }}<input type="date" name="date_of_birth" value="{{ old('date_of_birth', $user->date_of_birth) }}" @disabled(!$canEditDob)></label>
                <label>{{ __('Country') }}<select name="country" @disabled(!$canEditCountry)>@foreach(getCountries() as $country)<option value="{{ $country['name'] }}" @selected(old('country', $user->country) === $country['name'])>{{ $country['name'] }}</option>@endforeach</select></label>
                <label>{{ __('City') }}<input name="city" value="{{ old('city', $user->city) }}"></label>
                <label>{{ __('Postal code') }}<input name="zip_code" value="{{ old('zip_code', $user->zip_code) }}"></label>
                <label class="cp-profile-field-full">{{ __('Address') }}<input name="address" value="{{ old('address', $user->address) }}"></label>
            </div>
            <button class="cp-module-primary" type="submit">{{ __('Save changes') }}</button>
        </form>
    </div>
@endsection
