@extends('customer_portal.layouts.user')

@section('title', $feature)
@section('body_class', 'cp-more-body')

@push('styles')
    <link rel="stylesheet" href="{{ asset('customer-portal/more.css') }}">
@endpush

@section('header_account')
    <h1 class="cp-more-page-title">{{ $feature }}</h1>
@endsection

@section('content')
    <section class="cp-more-unavailable" role="status">
        <p>{{ __('This feature is not available in the customer portal yet.') }}</p>
        <a href="{{ route('user.more.index') }}">{{ __('Back to More') }}</a>
    </section>
@endsection
