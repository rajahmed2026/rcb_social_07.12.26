@extends('frontend.layouts.app')

@section('title', __('site.about.title'))

@section('content')
    <div class="container">
        <div class="page-head">
            <h1>{{ __('site.about.title') }}</h1>
            <p>{{ __('site.about.subtitle') }}</p>
        </div>

        <section class="section">
            <div class="card about-card about-hero">
                <div class="about-hero-copy">
                    @if (trim(strip_tags($whoHtml)) !== '')
                        <h2>{{ __('site.about.who_we_are') }}</h2>
                    @endif
                    <div class="about-hero-body" id="aboutBody">
                        <div class="about-rich">{!! $whoHtml !!}</div>
                        @if (filled($believeText))
                            <p>{{ $believeText }}</p>
                        @endif
                    </div>
                    @if (trim(strip_tags($whoHtml)) !== '' || filled($believeText))
                        <button type="button" class="about-more-btn" id="aboutMoreBtn"
                                data-more="{{ __('site.about.see_more') }}" data-less="{{ __('site.about.see_less') }}"
                                aria-expanded="false" aria-controls="aboutBody">
                            <span>{{ __('site.about.see_more') }}</span>
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                    @endif
                </div>
                <figure class="about-hero-media">
                    <img src="{{ asset($aboutImage) }}" alt="{{ __('site.about.about_image_alt') }}" fetchpriority="high" loading="eager">
                    <figcaption class="about-hero-badge">{{ __('site.about.since') }} {{ $since }}</figcaption>
                </figure>
            </div>
        </section>

        <section class="section">
            <div class="stats-grid">
                <div class="card stat-card">
                    <span class="stat-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                    </span>
                    <span class="stat-number">{{ $matchesPlayed }}</span>
                    <span class="stat-label">{{ __('site.records.matches_played') }}</span>
                </div>
                <div class="card stat-card">
                    <span class="stat-icon gold">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 21h8M12 17v4"/><path d="M7 4h10v4a5 5 0 0 1-10 0V4z"/><path d="M7 5H4v1.5A3.5 3.5 0 0 0 7.5 10M17 5h3v1.5A3.5 3.5 0 0 1 16.5 10"/></svg>
                    </span>
                    <span class="stat-number">{{ $wins }}</span>
                    <span class="stat-label">{{ __('site.about.victories') }}</span>
                </div>
                <div class="card stat-card">
                    <span class="stat-icon green">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    </span>
                    <span class="stat-number">{{ $playerCount }}</span>
                    <span class="stat-label">{{ __('site.about.squad_players') }}</span>
                </div>
                <div class="card stat-card">
                    <span class="stat-icon violet">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 22V3"/><path d="M4 3h13l-2.5 4L17 11H4"/></svg>
                    </span>
                    <span class="stat-number">{{ $since }}</span>
                    <span class="stat-label">{{ __('site.about.since') }}</span>
                </div>
            </div>
        </section>

        @if (filled($missionText) || filled($visionText))
        <section class="section">
            <div class="about-columns">
                @if (filled($missionText))
                    <div class="card">
                        <h2>{{ __('site.about.mission') }}</h2>
                        <p>{{ $missionText }}</p>
                    </div>
                @endif
                @if (filled($visionText))
                    <div class="card">
                        <h2>{{ __('site.about.vision') }}</h2>
                        <p>{{ $visionText }}</p>
                    </div>
                @endif
            </div>
        </section>
        @endif

        @if (filled($homeText))
            <section class="section">
                <div class="card about-card">
                    <h2>{{ __('site.about.home_ground') }}</h2>
                    <p>{{ $homeText }}</p>
                    <p>{{ __('site.about.join_before') }} <a href="{{ route('be-a-player.create') }}" class="text-link">{{ __('site.be_a_player') }}</a> {{ __('site.about.join_after') }}</p>
                </div>
            </section>
        @endif

        @if ($customSections->isNotEmpty())
            <section class="section">
                <div class="about-columns">
                    @foreach ($customSections as $section)
                        <article class="card about-card">
                            <h2>{{ $section['title'] }}</h2>
                            <p>{!! nl2br(e($section['body'])) !!}</p>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
