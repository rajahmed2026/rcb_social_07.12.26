@extends('frontend.layouts.app')

@section('title', $post->display_title)

@php
    $metaDescription = $post->display_excerpt ?: \Illuminate\Support\Str::limit(trim((string) $post->display_content), 155);
@endphp
@section('meta_description', $metaDescription)
@section('og_type', 'article')
@if ($post->image)
    @section('og_image', asset($post->image))
@endif

@push('head')
    <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'NewsArticle',
            'headline' => \Illuminate\Support\Str::limit($post->display_title, 110),
            'description' => \Illuminate\Support\Str::limit(strip_tags((string) ($post->display_excerpt ?: $post->display_content)), 200),
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => route('news.show', $post)],
            'url' => route('news.show', $post),
            'image' => $post->image ? [asset($post->image)] : [asset('images/logo.png')],
            'datePublished' => $post->published_at?->toAtomString(),
            'dateModified' => $post->updated_at?->toAtomString(),
            'inLanguage' => app()->getLocale(),
            'author' => ['@type' => 'Organization', 'name' => __('site.rcb_team_name')],
            'publisher' => [
                '@type' => 'Organization',
                'name' => __('site.rcb_team_name'),
                'logo' => ['@type' => 'ImageObject', 'url' => asset('images/logo.png')],
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
    </script>
@endpush

@section('content')
@php
    $keyInfo = collect($post->details ?? [])
        ->filter(fn ($row) => trim((string) ($row['label'] ?? '')) !== '' && trim((string) ($row['value'] ?? '')) !== '')
        ->values();
@endphp
<section class="nd-section">
    <div class="container">
        <nav class="nd-crumb" aria-label="{{ __('site.breadcrumb') }}">
            <a href="{{ route('home') }}">{{ __('site.nav.home') }}</a>
            <span>/</span>
            <a href="{{ route('news.index') }}">{{ __('site.nav.news') }}</a>
            <span>/</span>
            <span class="nd-crumb-current">{{ \Illuminate\Support\Str::limit($post->display_title, 60) }}</span>
        </nav>

        <div class="nd-layout">
            <article class="nd-article">
                <header class="nd-head">
                    <div class="nd-eyebrow">
                        <span class="nd-chip"><i class="nd-dot"></i> {{ __('site.nav.news') }}</span>
                        <span class="nd-headdate">{{ $post->published_at?->translatedFormat('d M Y') }}</span>
                    </div>

                    <h1 class="nd-title">{{ $post->display_title }}</h1>
                </header>

                @if ($post->image)
                    <figure class="nd-hero">
                        <img src="{{ asset($post->image) }}" alt="{{ $post->display_title }}">
                    </figure>
                @endif

                <div class="nd-divider" aria-hidden="true"></div>

                @if ($post->display_excerpt)
                    <p class="nd-intro">{{ $post->display_excerpt }}</p>
                @endif

                @if ($keyInfo->isNotEmpty())
                    @if ($post->display_excerpt)
                        <div class="nd-divider" aria-hidden="true"></div>
                    @endif
                    <dl class="nd-details">
                        @foreach ($keyInfo as $row)
                            <div class="nd-detail-row">
                                <dt>{{ $row['label'] }}</dt>
                                <span class="nd-detail-colon">:</span>
                                <dd>{{ $row['value'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif

                @if (trim((string) $post->display_content) !== '')
                    <div class="nd-content">
                        {!! nl2br(e((string) $post->display_content)) !!}
                    </div>
                @endif

                <div class="nd-footer">
                    <a href="{{ route('news.index') }}" class="nd-back">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                        {{ __('site.news.back') }}
                    </a>
                </div>
            </article>

            <aside class="nd-aside">
                @if ($related->isNotEmpty())
                    <div class="nd-side-card">
                        <h2 class="nd-side-title">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2"/></svg>
                            {{ __('site.news.related') }}
                        </h2>
                        <div class="nd-side-list">
                            @foreach ($related as $item)
                                <a href="{{ route('news.show', $item) }}" class="nd-side-item">
                                    <div class="nd-side-thumb">
                                        @if ($item->image)
                                            <img src="{{ asset($item->image) }}" alt="{{ $item->display_title }}" loading="lazy">
                                        @else
                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        @endif
                                    </div>
                                    <div class="nd-side-text">
                                        <h3>{{ \Illuminate\Support\Str::limit($item->display_title, 70) }}</h3>
                                        <span>{{ $item->published_at?->translatedFormat('d M Y') }}</span>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                        <a href="{{ route('news.index') }}" class="nd-side-more">
                            {{ __('site.view_all') }}
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </div>
                @endif
            </aside>
        </div>
    </div>
</section>
@endsection
