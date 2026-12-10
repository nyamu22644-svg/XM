@extends('customer_portal.layouts.user')

@section('title', __('More'))
@section('body_class', 'cp-more-body')

@push('styles')
    <link rel="stylesheet" href="{{ asset('customer-portal/more.css') }}">
@endpush

@section('header_account')
    <h1 class="cp-more-page-title">{{ __('More') }}</h1>
@endsection

@section('content')
    <div class="cp-more-page">
        <section class="cp-more-promotions" aria-label="{{ __('Promotions') }}">
            @foreach($banners as $banner)
                @php
                    $promoLink = $banner->button_link ?: $banner->primary_link;
                @endphp
                @if($promoLink)
                    <a class="cp-more-promo-card" href="{{ $promoLink }}">
                @else
                    <div class="cp-more-promo-card">
                @endif
                    <span class="cp-more-promo-copy">
                        <strong>{{ $banner->title }}</strong>
                        @if($banner->subtitle)
                            <span>{{ $banner->subtitle }}</span>
                        @endif
                    </span>
                    <svg class="cp-more-trophy" viewBox="0 0 130 112" aria-hidden="true">
                        <path class="cp-more-confetti" d="m18 18 5 5m-3-13 1 7m9-2-7 3m75 5 5-6m-2 12 7-3m-14-10 5 2M42 8l2 6m35 74 5-5m-51 9-4 5m63-9 5 4"/>
                        <path class="cp-more-trophy-cup" d="M43 26h43v19c0 18-9 29-21 29S43 63 43 45V26Zm0 8H28v8c0 14 7 22 18 22m40-30h15v8c0 14-7 22-18 22M58 74v14m14-14v14M48 91h49M54 98h37"/>
                        <path class="cp-more-trophy-star" d="m64 37 2.5 5.2 5.8.8-4.2 4.1 1 5.8-5.1-2.7-5.2 2.7 1-5.8-4.2-4.1 5.8-.8L64 37Z"/>
                        <path class="cp-more-trophy-base" d="M52 88h25v4H52zM46 97h37v4H46z"/>
                    </svg>
                @if($promoLink)
                    </a>
                @else
                    </div>
                @endif
            @endforeach
        </section>

        <nav class="cp-more-categories" aria-label="{{ __('More categories') }}">
            @foreach($sections as $section)
                <button class="cp-more-category {{ $loop->first ? 'is-active' : '' }}" type="button" data-more-category="{{ $section['id'] }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                    {{ $section['label'] }}
                </button>
            @endforeach
        </nav>

        <div class="cp-more-sections">
            @foreach($sections as $section)
                @if(count($section['items']))
                    <section class="cp-more-section" id="more-{{ $section['id'] }}" data-more-section="{{ $section['id'] }}">
                        <h2>{{ $section['label'] }}</h2>
                        <div class="cp-more-grid">
                            @foreach($section['items'] as $item)
                                <a class="cp-more-card" href="{{ $item['destination'] }}">
                                    <span class="cp-more-card-icon cp-more-icon-{{ $item['icon'] }}" aria-hidden="true">
                                        @switch($item['icon'])
                                            @case('trophy')
                                                <svg viewBox="0 0 24 24"><path d="M8 21h8m-4-4v4m-5-18h10v5a5 5 0 0 1-10 0V3Zm0 2H4v2a4 4 0 0 0 4 4m8-6h4v2a4 4 0 0 1-4 4"/></svg>
                                                @break
                                            @case('gift')
                                                <svg viewBox="0 0 24 24"><path d="M3 10h18v11H3zM2 6h20v4H2zm10 0v15m0-15H7.5a2.5 2.5 0 1 1 2.2-3.7L12 6Zm0 0h4.5a2.5 2.5 0 1 0-2.2-3.7L12 6Z"/></svg>
                                                @break
                                            @case('refer')
                                                <svg viewBox="0 0 24 24"><circle cx="9" cy="7" r="4"/><path d="M2 21v-2a7 7 0 0 1 14 0v2m4-11v8m-4-4h8"/></svg>
                                                @break
                                            @case('diamond')
                                                <svg viewBox="0 0 24 24"><path d="m12 2 9 7-9 13L3 9l9-7Zm-9 7h18m-13 0 4 13 4-13M12 2v7"/></svg>
                                                @break
                                            @case('marketplace')
                                                <svg viewBox="0 0 24 24"><path d="M3 10h18v11H3zM2 10l2-7h16l2 7M7 21v-6h5v6m-8-11a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/></svg>
                                                @break
                                            @case('play')
                                                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="m10 8 6 4-6 4V8Z"/></svg>
                                                @break
                                            @case('quick-start')
                                                <svg viewBox="0 0 24 24"><path d="M3 12h4l3-7 4 14 3-7h4M5 5l2 2m10 10 2 2"/></svg>
                                                @break
                                            @case('microphone')
                                                <svg viewBox="0 0 24 24"><rect x="9" y="2" width="6" height="13" rx="3"/><path d="M5 10v2a7 7 0 0 0 14 0v-2m-7 9v3m-4 0h8"/></svg>
                                                @break
                                            @case('calendar')
                                                <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18m9 4 1.5 1.5L15 18l-1-2 2-1 1 1 2-1Z"/></svg>
                                                @break
                                            @case('tutorial')
                                                <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="13" rx="2"/><path d="m9 21 3-4 3 4m-6-12 3 2 4-4"/></svg>
                                                @break
                                            @case('platform-tutorial')
                                                <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="13" rx="2"/><path d="m10 8 5 3-5 3V8Zm-3 13h10m-5-4v4"/></svg>
                                                @break
                                            @case('deposit')
                                                <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="15" rx="2"/><path d="M7 3h10m-5 13V8m-3 3 3-3 3 3"/></svg>
                                                @break
                                            @case('withdraw')
                                                <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="15" rx="2"/><path d="M7 3h10m-5 5v8m-3-3 3 3 3-3"/></svg>
                                                @break
                                            @case('wallet')
                                                <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 9h18m-6 6h3"/></svg>
                                                @break
                                            @case('platform')
                                                <svg viewBox="0 0 24 24"><path d="M12 3 5 7v8l7 5 7-5V7l-7-4Z"/><circle cx="12" cy="12" r="2"/><path d="m5 7 5 3m9-3-5 3m-2 2v8"/></svg>
                                                @break
                                            @case('chat')
                                                <svg viewBox="0 0 24 24"><path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8A8.5 8.5 0 0 1 8.7 3.9a8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z"/></svg>
                                                @break
                                            @case('headset')
                                                <svg viewBox="0 0 24 24"><path d="M4 13v-2a8 8 0 0 1 16 0v2m-16 0v4a2 2 0 0 0 2 2h2v-7H6a2 2 0 0 0-2 2Zm16 0v4a2 2 0 0 1-2 2h-2v-7h2a2 2 0 0 1 2 2Zm-8 7h3"/></svg>
                                                @break
                                            @case('question')
                                                <svg viewBox="0 0 24 24"><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3m.1 4h.01M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                                                @break
                                        @endswitch
                                    </span>
                                    <span class="cp-more-card-label">{{ $item['label'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif
            @endforeach
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const categories = Array.from(document.querySelectorAll('[data-more-category]'));
            const sections = Array.from(document.querySelectorAll('[data-more-section]'));

            function setActiveCategory(id) {
                categories.forEach((category) => {
                    const active = category.dataset.moreCategory === id;
                    category.classList.toggle('is-active', active);
                    category.setAttribute('aria-pressed', active ? 'true' : 'false');
                    if (active) category.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
                });
            }

            categories.forEach((category) => category.addEventListener('click', () => {
                const id = category.dataset.moreCategory;
                const section = document.getElementById('more-' + id);
                setActiveCategory(id);
                if (section) section.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }));

            if ('IntersectionObserver' in window) {
                const observer = new IntersectionObserver((entries) => {
                    const visible = entries
                        .filter((entry) => entry.isIntersecting)
                        .sort((left, right) => right.intersectionRatio - left.intersectionRatio)[0];
                    if (visible) setActiveCategory(visible.target.dataset.moreSection);
                }, { rootMargin: '-180px 0px -65% 0px', threshold: [0, .1, .4] });
                sections.forEach((section) => observer.observe(section));
            }
        })();
    </script>
@endpush
