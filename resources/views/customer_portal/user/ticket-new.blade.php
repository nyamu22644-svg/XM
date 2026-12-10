@extends('customer_portal.layouts.user')
@section('title', __('New support request'))
@section('content')
<div class="cp-module-page"><header class="cp-module-header"><div><h1>{{ __('New support request') }}</h1><p>{{ __('Describe your issue and our team will respond in this thread.') }}</p></div></header>
@if($errors->any())<div class="cp-module-notice cp-module-notice-error">{{ $errors->first() }}</div>@endif
<form class="cp-profile-form cp-ticket-form" action="{{ route('user.ticket.new-store') }}" method="POST" enctype="multipart/form-data">@csrf
<label>{{ __('Subject') }}<input name="title" required value="{{ old('title') }}"></label><label>{{ __('Category') }}<select name="label" required><option value="">{{ __('Choose a category') }}</option>@foreach($labels as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach</select></label><label>{{ __('Priority') }}<select name="priority" required><option value="normal">{{ __('Normal') }}</option><option value="low">{{ __('Low') }}</option><option value="high">{{ __('High') }}</option></select></label><label>{{ __('Message') }}<textarea name="message" rows="7" required>{{ old('message') }}</textarea></label><label>{{ __('Attachment (optional)') }}<input type="file" name="attach" accept=".gif,.jpg,.jpeg,.png"></label><button class="cp-module-primary" type="submit">{{ __('Send request') }}</button></form></div>
@endsection
