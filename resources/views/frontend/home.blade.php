@extends('frontend.layouts.app')

@section('title', __('site.nav.home'))

@section('content')
    <div class="container hero-wrap">
        @php
            $heroSlides = $sliders->isNotEmpty()
                ? $sliders->map(fn ($slider) => [
                    'image' => $slider->image,
                    'alt' => $slider->display_title ?: __('site.rcb_team_name'),
                ])->all()
                : [
                    ['image' => 'images/banner1.webp', 'alt' => __('site.rcb_team_name')],
                    ['image' => 'images/banner2.webp', 'alt' => __('site.rcb_team_name')],
                    ['image' => 'images/banner3.webp', 'alt' => __('site.rcb_team_name')],
                ];
        @endphp
        <section class="hero-slider" id="heroSlider">
            <div class="hero-track" id="heroTrack">
                @foreach ($heroSlides as $i => $slide)
                    <div class="hero-slide">
                        <img src="{{ asset($slide['image']) }}" alt="{{ $slide['alt'] }}" @if ($i > 0) loading="lazy" @else fetchpriority="high" decoding="async" @endif>
                    </div>
                @endforeach
            </div>
            <div class="hero-dots">
                @foreach ($heroSlides as $i => $slide)
                    <button class="hero-dot {{ $i === 0 ? 'active' : '' }}" data-slide="{{ $i }}" aria-label="{{ __('site.slide') }} {{ $i + 1 }}"></button>
                @endforeach
            </div>
        </section>
    </div>

    <div class="container">
        @if ($liveMatches->isNotEmpty())
            <section class="section home-live-section">
                <div class="section-head">
                    <h2><span class="home-live-indicator"></span>{{ __('site.live_score.live_match') }}</h2>
                    <a href="{{ route('fixtures.index', ['status' => 'live']) }}" class="btn-viewall">{{ __('site.view_all') }}
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>
                <div class="match-grid">
                    @foreach ($liveMatches as $match)
                        @include('frontend.partials.live-match-card', ['match' => $match])
                    @endforeach
                </div>
            </section>
        @endif

        <section class="section">
            <div class="section-head">
                <h2>{{ __('site.latest_result') }}</h2>
                <a href="{{ route('fixtures.index', ['status' => 'completed']) }}" class="btn-viewall">{{ __('site.view_all') }}
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            <div class="match-grid match-grid--swipe">
                @forelse ($latestResults as $result)
                    <div class="match-card" data-href="{{ route('scoreboard.show', $result->scoreboard_route_key) }}">
                        <span class="badge badge-matchno">{{ __('site.match') }} {{ $result->match_number }}</span>
                        <span class="badge badge-completed">{{ __('site.completed') }}</span>
                        <div class="match-date-pill">{{ $result->match_date->translatedFormat('d M Y') }}</div>
                        <div class="match-teams">
                            <div class="match-team">
                                <img loading="lazy" class="team-logo" src="{{ $result->rcb_logo_url }}" alt="{{ __('site.rcb_team_name') }}">
                                <div class="match-score">{{ $result->rcb_score ?? '-' }} <small>({{ $result->rcb_overs ?? '-' }})</small></div>
                            </div>
                            <span class="vs-badge">{{ __('site.vs') }}</span>
                            <div class="match-team right">
                                <div class="match-score">{{ $result->opponent_score ?? '-' }} <small>({{ $result->opponent_overs ?? '-' }})</small></div>
                                @if ($result->opponent_logo_url)
                                    <img loading="lazy" class="team-logo opponent" src="{{ $result->opponent_logo_url }}" alt="{{ $result->display_opponent_name }}">
                                @else
                                    <span class="team-logo opponent">{{ mb_strtoupper(mb_substr($result->opponent_name, 0, 2)) }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="match-names">
                            <span>{{ __('site.rcb_team_name') }}</span>
                            <span>{{ $result->display_opponent_name }}</span>
                        </div>
                        <div class="match-footer {{ $result->won ? '' : 'lost' }}">{{ $result->result_label }}</div>
                    </div>
                @empty
                    <div class="card"><p class="muted">{{ __('site.no_completed_matches') }}</p></div>
                @endforelse
            </div>
        </section>

        <section class="section">
            <div class="section-head">
                <h2>{{ __('site.upcoming_fixtures') }}</h2>
                <a href="{{ route('fixtures.index', ['status' => 'upcoming']) }}" class="btn-viewall">{{ __('site.view_all') }}
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            <div class="match-grid match-grid--swipe">
                @forelse ($upcomingMatches as $match)
                    <div class="match-card" data-href="{{ route('scoreboard.show', $match->scoreboard_route_key) }}">
                        <span class="badge badge-matchno">{{ __('site.match') }} {{ $match->match_number }}</span>
                        <span class="badge badge-upcoming">{{ __('site.upcoming') }}</span>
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
                            <span>{{ __('site.rcb_team_name') }}</span>
                            <span>{{ $match->display_opponent_name }}</span>
                        </div>
                        <div class="match-footer">📍 {{ $match->venue }}</div>
                    </div>
                @empty
                    <div class="card"><p class="muted">{{ __('site.no_upcoming_fixtures') }}</p></div>
                @endforelse
            </div>
        </section>

        <section class="section">
            <div class="section-head">
                <h2>{{ __('site.latest_news') }}</h2>
                <a href="{{ route('news.index') }}" class="btn-viewall">{{ __('site.view_all') }}
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            <div class="news-grid">
                @forelse ($latestNews as $post)
                    <a href="{{ route('news.show', $post) }}" class="news-card">
                        <div class="news-thumb">
                            @if ($post->image)
                                <img src="{{ asset($post->image) }}" alt="{{ $post->display_title }}" loading="lazy">
                            @else
                                <div class="news-thumb-placeholder">📰</div>
                            @endif
                            <span class="news-date-pill">📅 {{ $post->published_at?->translatedFormat('d M Y') }}</span>
                        </div>
                        <div class="news-body">
                            <h3>{{ $post->display_title }}</h3>
                            <p>{{ \Illuminate\Support\Str::limit($post->display_excerpt, 120) }}</p>
                            <div class="news-foot">
                                <span>{{ __('site.read_more') }}</span>
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </div>
                        </div>
                    </a>
                @empty
                    <div class="card"><p class="muted">{{ __('site.no_news') }}</p></div>
                @endforelse
            </div>
        </section>

        <section class="section">
            <div class="section-head">
                <h2>{{ __('site.players') }}</h2>
                <a href="{{ route('players.index') }}" class="btn-viewall">{{ __('site.view_all') }}
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            <div class="player-carousel">
                <div class="player-track" id="playerTrack">
                    @forelse ($players as $player)
                        <div class="player-slide">
                            <div class="pcard">
                                <div class="pcard-img-wrap">
                                    @if ($player->player_tag)
                                        <span class="pcard-tag">{{ $player->player_tag }}</span>
                                    @endif

                                    <img loading="lazy" src="{{ asset('images/logo2.png') }}" alt="" class="pcard-bg-logo" aria-hidden="true">

                                    @if ($player->photo_url)
                                        <img src="{{ $player->photo_url }}" alt="{{ $player->name }}" class="pcard-player-img" loading="lazy">
                                    @else
                                        <div class="pcard-initials">{{ $player->initials }}</div>
                                    @endif

                                    <div class="pcard-overlay">
                                        <h4>{{ __('site.player_stats') }}</h4>
                                        <div class="pcard-stats">
                                            <div class="pcard-stat"><span class="pcard-statnum">{{ $player->matches_played }}</span><span class="pcard-statlabel">{{ __('site.matches') }}</span></div>
                                            <div class="pcard-stat"><span class="pcard-statnum">{{ $player->runs }}</span><span class="pcard-statlabel">{{ __('site.runs') }}</span></div>
                                            <div class="pcard-stat"><span class="pcard-statnum">{{ $player->wickets }}</span><span class="pcard-statlabel">{{ __('site.wickets') }}</span></div>
                                        </div>
                                        <a href="{{ route('players.profile', $player) }}" class="pcard-viewbtn">{{ __('site.view_profile') }} &rarr;</a>
                                    </div>
                                </div>
                                <div class="pcard-bottom">
                                    <div class="pcard-roleicon">
                                        @if ($player->role_icon_path)
                                            <img loading="lazy" src="{{ $player->role_icon_path }}" alt="" class="pcard-icon-img">
                                        @else
                                            {{ $player->role === 'Bowler' ? '&#127919;' : ($player->role === 'Wicketkeeper' ? '&#129524;' : ($player->role === 'All-rounder' ? '&#9889;' : '&#127951;')) }}
                                        @endif
                                    </div>
                                    <div class="pcard-name">{{ $player->display_name }}</div>
                                    <span class="pcard-rolepill">{{ $player->display_role }}</span>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="card"><p class="muted">{{ __('site.no_players') }}</p></div>
                    @endforelse
                </div>
                <button class="carousel-btn carousel-prev" id="playerPrev" aria-label="{{ __('site.prev') }}">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                </button>
                <button class="carousel-btn carousel-next" id="playerNext" aria-label="{{ __('site.next') }}">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
            </div>
        </section>

        <section class="section">
            <div class="section-head">
                <h2>{{ __('site.our_sponsors') }}</h2>
                <a href="{{ route('sponsors.index') }}" class="btn-viewall">{{ __('site.view_all') }}
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            @if ($sponsors->isNotEmpty())
                <div class="sponsors-scroll">
                    <div class="sponsors-track">
                        @foreach ([0, 1] as $loopCopy)
                            @foreach ($sponsors as $sponsor)
                                <div class="sponsor-item">
                                    <div class="sponsor-box">
                                        @if ($sponsor->logo)
                                            <img loading="eager" decoding="async" src="{{ asset($sponsor->logo) }}" alt="{{ $sponsor->display_name }}" title="{{ $sponsor->display_name }}" onerror="this.onerror=null;this.style.display='none';this.nextElementSibling && (this.nextElementSibling.style.display='grid');">
                                            <span class="sponsor-fallback" style="display:none;">{{ $sponsor->display_name }}</span>
                                        @else
                                            {{ $sponsor->display_name }}
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        @endforeach
                    </div>
                </div>
            @else
                <div class="card"><p class="muted">{{ __('site.no_sponsors') }}</p></div>
            @endif
        </section>
    </div>
@endsection

