@extends('frontend.layouts.app')

@section('title', __('site.search_page.title'))
@section('meta_robots', 'noindex, follow')

@section('content')
    <div class="container">
        <div class="page-head">
            <h1>{{ __('site.search_page.title') }}</h1>
            @if ($query !== '')
                <p>{{ __('site.results_for', ['q' => $query]) }}</p>
            @else
                <p>{{ __('site.search_page.subtitle') }}</p>
            @endif
        </div>

        @if ($query === '')
            <div class="card"><p class="muted">{{ __('site.search_page.empty') }}</p></div>
        @endif

        @if ($players->isNotEmpty())
            <section class="section">
                <div class="section-head"><h2>{{ __('site.players') }}</h2></div>
                <div class="player-grid">
                    @foreach ($players as $player)
                        <div class="card player-card">
                            <div class="player-avatar">{{ $player->initials }}</div>
                            <h3><a href="{{ route('players.profile', $player) }}">{{ $player->display_name }}</a></h3>
                            <a href="{{ route('players.profile', $player) }}" class="btn btn-outline" style="margin-top:.5rem;">{{ __('site.view_profile') }}</a>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($teams->isNotEmpty())
            <section class="section">
                <div class="section-head"><h2>{{ __('site.teams_page.title') }}</h2></div>
                <div class="tcard-grid">
                    @foreach ($teams as $team)
                        <a href="{{ route('teams.profile', $team->slug) }}" class="tcard">
                            <div class="tcard-logo-row">
                                <div class="tcard-logo-ring">
                                    @if ($team->logo_url)
                                        <img loading="lazy" src="{{ $team->logo_url }}" alt="{{ $team->name }}" class="tcard-logo">
                                    @else
                                        <div class="tcard-logo-fallback">{{ mb_strtoupper(mb_substr($team->name, 0, 2)) }}</div>
                                    @endif
                                </div>
                            </div>
                            <div class="tcard-body">
                                <h3 class="tcard-name">{{ $team->display_name }}</h3>
                                @if ($team->short_name)
                                    <p class="tcard-short">{{ $team->short_name }}</p>
                                @endif
                                @if ($team->location)
                                    <p class="muted">{{ $team->location }}</p>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($matches->isNotEmpty())
            <section class="section">
                <div class="section-head"><h2>{{ __('site.matches') }}</h2></div>
                <div class="match-grid">
                    @foreach ($matches as $match)
                        <div class="match-card" data-href="{{ route('scoreboard.show', $match->scoreboard_route_key) }}">
                            <span class="badge badge-matchno">{{ __('site.match') }} {{ $match->match_number }}</span>
                            <span class="badge badge-{{ $match->status }}">{{ __('site.match_status.' . $match->status) }}</span>
                            <div class="match-date-pill">{{ $match->match_date->translatedFormat('d M Y') }}</div>
                            <div class="match-teams">
                                <div class="match-team">
                                    <img loading="lazy" class="team-logo" src="{{ $match->rcb_logo_url }}" alt="{{ __('site.rcb_team_name') }}">
                                    <div class="match-score">-</div>
                                </div>
                                <span class="vs-badge">{{ __('site.vs') }}</span>
                                <div class="match-team right">
                                    <div class="match-score">-</div>
                                    @if ($match->opponent_logo_url)
                                        <img loading="lazy" class="team-logo opponent" src="{{ $match->opponent_logo_url }}" alt="{{ $match->display_opponent_name }}">
                                    @else
                                        <span class="team-logo opponent">{{ mb_strtoupper(mb_substr($match->opponent_name, 0, 2)) }}</span>
                                    @endif
                                </div>
                            </div>
                            <div class="match-names">
                                <a href="{{ route('teams.profile', 'real-challenger-boys') }}">{{ __('site.rcb_team_name') }}</a>
                                <a href="{{ route('teams.profile', \Illuminate\Support\Str::slug($match->opponent_name)) }}">{{ $match->display_opponent_name }}</a>
                            </div>
                            <div class="match-footer">📍 {{ $match->venue }}</div>
                            </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($news->isNotEmpty())
            <section class="section">
                <div class="section-head"><h2>{{ __('site.nav.news') }}</h2></div>
                <div class="news-grid">
                    @foreach ($news as $post)
                        <article class="card news-card">
                            <p class="news-date">📅 {{ $post->published_at?->format('d M Y') }}</p>
                            <h3>{{ $post->display_title }}</h3>
                            <a href="{{ route('news.show', $post) }}" class="read-more">{{ __('site.read_more') }} &rarr;</a>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($gallery->isNotEmpty())
            <section class="section">
                <div class="section-head"><h2>{{ __('site.nav.gallery') }}</h2></div>
                <div class="news-grid">
                    @foreach ($gallery as $photo)
                        <article class="card news-card">
                            <p class="news-date">{{ $photo->type === 'video' ? '🎬' : '🖼️' }} {{ $photo->display_date ?? '' }}</p>
                            <h3>
                                <a href="{{ $photo->type === 'video' ? route('pages.gallery-videos') : route('pages.gallery') }}">{{ $photo->display_title }}</a>
                            </h3>
                            <span class="muted">{{ $photo->type === 'video' ? __('site.gallery.video_gallery') : __('site.gallery.photo_gallery') }}</span>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($sponsors->isNotEmpty())
            <section class="section">
                <div class="section-head"><h2>{{ __('site.live_search.sponsors') }}</h2></div>
                <div class="sponsor-grid">
                    @foreach ($sponsors as $sponsor)
                        <a class="card sponsor-card" href="{{ route('sponsors.index') }}">
                            @if ($sponsor->logo)
                                <img class="sponsor-logo" src="{{ asset($sponsor->logo) }}" alt="{{ $sponsor->display_name }}" loading="lazy">
                            @endif
                            <span>{{ $sponsor->display_name }}</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        @if (!empty($pages))
            <section class="section">
                <div class="section-head"><h2>{{ __('site.live_search.pages') }}</h2></div>
                <div class="news-grid">
                    @foreach ($pages as $page)
                        <article class="card news-card">
                            <h3><a href="{{ $page['url'] }}">{{ $page['title'] }}</a></h3>
                            <a href="{{ $page['url'] }}" class="read-more">{{ __('site.read_more') }} &rarr;</a>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($query !== '' && $players->isEmpty() && $teams->isEmpty() && $matches->isEmpty() && $news->isEmpty() && $gallery->isEmpty() && $sponsors->isEmpty() && empty($pages))
            <div class="card">
                <p class="muted">{{ __('site.no_results_for', ['q' => $query]) }}</p>
                <p class="muted">{{ __('site.search_page.no_results') }}</p>
            </div>
        @endif
    </div>
@endsection
