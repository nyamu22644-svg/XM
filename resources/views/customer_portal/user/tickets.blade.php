@extends('customer_portal.layouts.user')
@section('title', __('Support'))
@section('content')
<div class="cp-module-page">
    <header class="cp-module-header"><div><h1>{{ __('Support') }}</h1><p>{{ __('Get help from the client-services team.') }}</p></div><a class="cp-module-primary" href="{{ route('user.ticket.new') }}">{{ __('New request') }}</a></header>
    <div class="cp-support-stats"><span><b>{{ $openTickets }}</b>{{ __('Open') }}</span><span><b>{{ $resolvedTickets }}</b>{{ __('Resolved') }}</span><span><b>{{ $closedTickets }}</b>{{ __('Closed') }}</span></div>
    <section class="cp-history-list">@forelse($tickets as $ticket)<a class="cp-ticket-row" href="{{ route('user.ticket.show', $ticket->uuid) }}"><span class="cp-ticket-status {{ $ticket->isOpen() ? 'is-open' : '' }}"></span><div><strong>{{ $ticket->title }}</strong><small>#{{ $ticket->uuid }} · {{ __('Created') }} {{ $ticket->created_at }}</small></div><div class="cp-history-value"><strong>{{ ucfirst($ticket->priority) }}</strong><small>{{ $ticket->isOpen() ? __('Open') : __('Closed') }}</small></div><b>›</b></a>@empty<div class="cp-portfolio-empty"><p>{{ __('No support requests yet.') }}</p><a href="{{ route('user.ticket.new') }}">{{ __('Create a request') }}</a></div>@endforelse</section>
    <div class="cp-pagination">{{ $tickets->links() }}</div>
</div>
@endsection
