@extends('backend.layout')

@section('title', __('site.live_score.admin_title'))

@section('content')
<main class="live-score-page live-score-index">
    <header class="li-head">
        <div>
            <h1><span class="li-live-dot"></span>{{ __('site.live_score.admin_title') }}</h1>
            <p>{{ __('site.live_score.index_sub') }}</p>
        </div>
        <div class="li-summary" aria-label="{{ __('site.live_score.match_summary') }}">
            <div class="li-summary-item"><strong>{{ $liveCount }}</strong><span>{{ __('site.live_score.status_live') }}</span></div>
            <div class="li-summary-item"><strong>{{ $upcomingCount }}</strong><span>{{ __('site.live_score.status_upcoming') }}</span></div>
        </div>
    </header>

    <div class="li-match-list">
        @forelse ($matches as $match)
            @php
                $isLive = $match->status === 'live';
                $statusClass = $isLive ? 'live' : 'upcoming';
                $statusLabel = $isLive
                    ? __('site.live_score.status_live')
                    : __('site.live_score.status_upcoming');
            @endphp
            <article class="li-card {{ $isLive ? 'is-live' : '' }}">
                <div class="li-match-main">
                    <span class="li-matchno">
                        <small>{{ __('site.live_score.match') }}</small>
                        <strong>{{ $match->match_number ?: $match->id }}</strong>
                    </span>
                    <div class="li-teams">
                        <div class="li-team">
                            <img src="{{ $match->rcb_logo_url }}" alt="{{ $rcbTeam?->display_name ?? 'Real Challenger Boys' }}">
                            <span>{{ $rcbTeam?->display_name ?? 'Real Challenger Boys' }}</span>
                        </div>
                        <span class="li-vs">VS</span>
                        <div class="li-team li-team-opponent">
                            @if ($match->opponent_logo_url)
                                <img src="{{ $match->opponent_logo_url }}" alt="{{ $match->display_opponent_name }}">
                            @else
                                <span class="li-logo-fallback" aria-hidden="true"><i class="fas fa-shield-alt"></i></span>
                            @endif
                            <span>{{ $match->display_opponent_name }}</span>
                        </div>
                    </div>
                </div>

                <div class="li-meta">
                    <span class="li-pill {{ $statusClass }}">{{ $statusLabel }}</span>
                    <span><i class="far fa-calendar" aria-hidden="true"></i> {{ $match->match_date->format('d M Y') }}</span>
                    @if ($match->venue)
                        <span><i class="fas fa-map-marker-alt" aria-hidden="true"></i> {{ $match->venue }}</span>
                    @endif
                </div>

                <div class="li-actions">
                    <a class="li-btn {{ $isLive ? 'live' : '' }}" href="{{ route('admin.live_scoring.console', $match) }}">
                        <i class="fas fa-broadcast-tower" aria-hidden="true"></i>
                        {{ $isLive ? __('site.live_score.continue_scoring') : __('site.live_score.open_console') }}
                    </a>
                    @if ($match->liveScoreSession)
                        <a class="li-btn li-btn-secondary" href="{{ route('live-score.show', $match->scoreboard_route_key) }}" target="_blank" rel="noopener">
                            <i class="fas fa-external-link-alt" aria-hidden="true"></i>
                            {{ __('site.live_score.public_view') }}
                        </a>
                    @endif
                </div>
            </article>
        @empty
            <div class="li-empty">
                <i class="fas fa-broadcast-tower" aria-hidden="true"></i>
                <p>{{ __('site.live_score.no_matches') }}</p>
            </div>
        @endforelse
    </div>

    @if ($matches->hasPages())
        <div class="li-pagination">
            <p>
                {{ __('site.admin.showing') }} {{ $matches->firstItem() ?: 0 }}
                {{ __('site.admin.to') }} {{ $matches->lastItem() ?: 0 }}
                {{ __('site.admin.of') }} {{ $matches->total() }}
                {{ __('site.admin.entries') }}
            </p>
            @include('backend.partials.pagination', ['paginator' => $matches])
        </div>
    @endif
</main>
@endsection
