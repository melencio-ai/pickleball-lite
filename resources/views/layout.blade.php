<!doctype html>
@php
    $workspace = request()->attributes->get('venue_context');
    $appShell = \App\Services\VenueContext::onApp() && auth()->check();
    $publicVenue = \App\Services\VenueContext::onBooking() ? $workspace : null;
    $staffVenue = auth()->check() && \App\Services\VenueContext::role() ? $workspace : null;
    $brandVenue = $publicVenue ?? $staffVenue;
    $logoVersion = $brandVenue
        ? (isset($media) ? $media->get('logo')?->version : $brandVenue->media()->where('kind','logo')->value('version'))
        : null;
    $logoUrl = $logoVersion ? \App\Services\VenueContext::url('book.image',['kind'=>'logo','version'=>$logoVersion],venue:$brandVenue) : null;
@endphp
<html lang="en" style="{{ \App\Services\VenueTheme::style(($venue ?? request()->attributes->get('venue_context'))?->brand_color) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1{{ $appShell ? ', viewport-fit=cover' : '' }}">
    <title>@yield('title') · {{ $brandVenue?->name ?? 'Pickle Lite' }}</title>
    <link rel="stylesheet" href="{{ asset('app.css') }}?v=calendar-cell2">
    @if($logoUrl)
        <link rel="icon" href="{{ $logoUrl }}">
    @else
        <x-platform-favicon/>
    @endif
    @if($publicVenue)
        <link rel="stylesheet" href="{{ asset('landing.css') }}?v=venue-menu1">
        <script src="{{ asset('landing-navigation.js') }}?v=3" defer></script>
    @endif
<link rel="stylesheet" href="/legal.css?v=1">
<link rel="stylesheet" href="/workspace.css?v=single-switcher1">
<script src="/workspace.js?v=9" defer></script>
<script src="{{ asset('messenger.js') }}?v=1" defer></script>
<link rel="stylesheet" href="/brand.css?v=roboto1">
</head>
@php
    $subscriptionStatus = $appShell && $workspace ? \App\Services\TrialAccess::subscription($workspace) : null;
    $rewardsState = $appShell && $workspace && \App\Services\VenueContext::role()==='owner' &&
        \App\Services\PlatformRewards::visible($workspace,$subscriptionStatus)
        ? \App\Services\PlatformRewards::summary($workspace,$subscriptionStatus) : null;
    $navigation = $appShell ? \App\Services\WorkspaceNavigation::build(auth()->user(),$staffVenue,$rewardsState) : null;
@endphp
<body @if($appShell) class="app-workspace" data-workspace-user="{{ auth()->id() }}" @endif>
    @if($publicVenue)
        <a class="site-skip" href="#main-content">Skip to content</a>
        <x-public-booking-header :venue="$publicVenue" :logo-version="$logoVersion"/>
    @else
    <header class="site-header">
        <div class="header-inner">
            @if($staffVenue)
                <a class="brand workspace-venue-brand" href="{{ $appShell ? route('app.venues') : \App\Services\VenueContext::url('staff.calendar') }}"
                    @if($appShell) data-workspace-switch-open title="Switch workspace: {{ $staffVenue->name }}" aria-label="Switch workspace: {{ $staffVenue->name }}, {{ $navigation['description'] }}" aria-haspopup="dialog" aria-controls="workspace-switcher" aria-expanded="false"
                    @else title="{{ $staffVenue->name }}" @endif>
                    @if($logoUrl)<img class="workspace-venue-logo" src="{{ $logoUrl }}" alt="" width="32" height="32">
                    @else<x-platform-mark class="workspace-venue-logo"/>@endif
                    @if($appShell)
                        <span class="workspace-header-identity"><span class="workspace-brand-name">{{ $staffVenue->name }}</span><small>{{ $navigation['description'] }}</small></span>
                        <span class="workspace-switch-chevron"><x-workspace-icon name="chevrons"/></span>
                    @else<span class="workspace-brand-name">{{ $staffVenue->name }}</span>@endif
                </a>
            @else
                <a class="brand" href="{{ $appShell ? route('app.venues') : (\App\Services\VenueContext::onApp() ? route('app.home') : \App\Services\VenueContext::url('landing')) }}" @if($appShell) data-workspace-switch-open title="Switch workspace" aria-label="Switch workspace: {{ $navigation['label'] }}, {{ $navigation['description'] }}" aria-haspopup="dialog" aria-controls="workspace-switcher" aria-expanded="false" @endif><x-platform-logo/> @if($appShell)<span class="workspace-switch-chevron"><x-workspace-icon name="chevrons"/></span>@endif</a>
            @endif
            @if($appShell)
            @if($rewardsState && !\App\Services\VenueContext::is('settings.rewards'))
                <x-rewards-widget :state="$rewardsState"/>
            @endif
            <div class="workspace-top-actions">
                <button type="button" class="workspace-toggle" aria-label="Toggle navigation" aria-controls="workspace-navigation" aria-expanded="true" data-workspace-toggle><x-workspace-icon name="menu"/></button>
                <a class="workspace-bell" href="{{ route('app.notifications.index') }}" aria-label="Notifications" aria-haspopup="dialog" aria-controls="notification-drawer" aria-expanded="false" data-notification-open data-notification-count-url="{{ route('app.notifications.count') }}"><x-workspace-icon name="bell"/><span class="unread-count" data-unread-count hidden>0</span></a>
                <span class="workspace-user" title="{{ auth()->user()->name }}"><x-workspace-icon name="user"/></span>
            </div>
            @endif
            <nav aria-label="Main navigation" @if($appShell) id="workspace-navigation" class="workspace-navigation" @endif>
                @if(\App\Services\VenueContext::onApp())
                    @auth
                        <x-workspace-navigation :navigation="$navigation"/>
                    @else
                        <a href="{{ route('product.home') }}">About Pickle Lite</a>
                    @endauth
                @elseif(\App\Services\VenueContext::onBooking())
                    <a href="{{ \App\Services\VenueContext::url('landing') }}">Venue website</a>
                    <a href="{{ \App\Services\VenueContext::url('book') }}">Book now</a>
                    <a href="{{ \App\Services\VenueContext::url('open-play') }}">Open Play</a>
                    <a href="{{ route('app.login') }}">Staff sign in</a>
                @else
                    @auth
                        <a href="{{ \App\Services\VenueContext::url('landing') }}">Website</a>
                        <a href="{{ \App\Services\VenueContext::url('book') }}">Public booking</a>
                        <a href="{{ route('staff.calendar') }}">Calendar</a>
                        <a href="{{ route('staff.open-play') }}">Open Play</a>
                        @can('manage-venue')
                            <a href="{{ route('settings.website') }}">Website settings</a>
                            <a href="{{ route('settings') }}">Settings</a>
                        @endcan
                        <button type="button" class="quiet" aria-haspopup="dialog" aria-controls="sign-out-confirmation" data-sign-out-open>Sign out</button>
                    @else
                        <a href="{{ \App\Services\VenueContext::url('landing') }}">Venue website</a>
                        <a href="{{ \App\Services\VenueContext::url('book') }}">Book now</a>
                        <a href="{{ \App\Services\VenueContext::url('open-play') }}">Open Play</a>
                        <a href="{{ route('login') }}">Staff sign in</a>
                    @endauth
                @endif
            </nav>
        </div>
        @if(!$appShell && \App\Services\VenueContext::onApp() && $workspace && auth()->check())
            <div class="workspace-strip header-inner">
                <strong>{{ $workspace->name }}</strong>
                <span class="muted">{{ ucfirst(\App\Services\VenueContext::role() ?? '') }}</span>
                <a href="{{ route('app.venues') }}">Switch venue</a>
            </div>
        @endif
    </header>
    @endif
    @if($appShell)<button type="button" class="workspace-backdrop" data-workspace-close aria-label="Close navigation" hidden></button>@endif
    <main id="main-content" class="page @yield('page-class')">
        @if($workspace && $appShell && $workspace->self_service)
            @if($subscriptionStatus?->status==='trial' && \App\Services\TrialAccess::allowed($workspace))
                <div class="workspace-trial"><x-workspace-icon name="clock"/><span>{{ max(1,(int)ceil(now()->diffInSeconds(\Carbon\CarbonImmutable::parse($subscriptionStatus->trial_ends_at))/86400)) }} days left in your trial</span>@can('manage-venue')<a href="{{ \App\Services\VenueContext::url('settings.subscription') }}">{{ \App\Services\TrialAccess::canExtend($subscriptionStatus) ? 'Extend trial' : 'View subscription' }}</a>@endcan</div>
            @elseif(!\App\Services\TrialAccess::allowed($workspace))
                <div class="workspace-trial expired"><x-workspace-icon name="clock"/><span>Subscription inactive. Existing bookings remain available.</span>@can('manage-venue')<a href="{{ \App\Services\VenueContext::url('settings.subscription') }}">View subscription</a>@endcan</div>
            @endif
        @endif
        @if($appShell && $workspace && \App\Services\VenueContext::role()==='owner' && !\App\Services\VenueContext::is('settings.subscription') && \App\Services\SubscriptionPlans::eligible($workspace,$subscriptionStatus,auth()->user()))
            <div class="workspace-trial" data-subscription-promo><x-workspace-icon name="gift"/><span><strong>Special offer: 50% off your first year — ₱5,000</strong></span><a href="{{ \App\Services\VenueContext::url('settings.subscription') }}#special-offer">Claim offer</a></div>
        @endif
        @if(session('notification_notice'))
            <p class="notice" role="status">{{ session('notification_notice') }}</p>
        @endif
        @if(session('status'))
            <div class="notice success" role="status" data-toast-success>{{ session('status') }}</div>
        @endif
        @if($errors->any() && !\App\Services\VenueContext::is('book'))
            <div class="notice error" role="alert">
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @yield('content')
    </main>
    <footer class="legal-footer">
        @if($appShell && ($helpPath=\App\Services\HelpLibrary::contextPath()) && ($helpUrl=\App\Services\HelpLibrary::appLink($helpPath)))<p style="text-align:center;margin:0 0 12px;font-size:12px"><a href="{{ $helpUrl }}" target="_blank" rel="noopener noreferrer">Help with this page <x-booking-icon name="chevron-right"/></a></p>@endif
        @if($publicVenue)
            <p style="text-align:center;margin:0 0 12px;font-size:12px">{{ $publicVenue->name }} · <x-powered-by/> · <a href="{{ route('app.login') }}">Staff sign in</a></p>
        @endif
        <x-legal-links :venue="$publicVenue ?? $venue ?? null" />
    </footer>
@if($appShell)
    <x-workspace-mobile-nav :navigation="$navigation"/>
    <x-workspace-switcher :navigation="$navigation" :venue="$staffVenue"/>
    <x-notification-drawer />
@endif
@if($rewardsState)<x-rewards-drawer :state="$rewardsState" :venue="$workspace"/>@endif
@if(auth()->check() && !\App\Services\VenueContext::onBooking())
    <x-sign-out-dialog />
@endif
<div class="app-toast-region" data-toast-region aria-live="polite" aria-atomic="false"></div>
</body>
</html>
