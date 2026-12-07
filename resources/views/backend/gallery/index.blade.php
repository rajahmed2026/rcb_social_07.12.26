@extends('backend.layout')

@section('title', __('site.admin.gallery'))

@section('content')
<div class="apl-head">
    <h2 class="apl-title"><i class="fas fa-images apl-title-ico"></i> {{ __('site.admin.gallery') }}</h2>
    <nav>
        <ol class="apl-crumb">
            <li><a class="apl-crumb-link" href="{{ route('admin.dashboard') }}">{{ __('site.admin.dashboard') }} /</a></li>
            <li class="apl-crumb-current">{{ __('site.admin.gallery') }}</li>
        </ol>
    </nav>
</div>

<div class="apl-tabs-row">
    <div class="apl-tabs">
        <a href="{{ route('admin.gallery.index') }}" class="apl-tab active">
            <i class="fas fa-list"></i> {{ __('site.admin.manage_gallery') }}
        </a>
        <a href="{{ route('admin.gallery.create') }}" class="apl-tab">
            <i class="fas fa-plus-circle"></i> {{ __('site.admin.add_gallery') }}
        </a>
    </div>
    <div class="apl-tabs-actions">
        <a href="{{ route('admin.gallery.create') }}" class="apl-addbtn">
            <i class="fas fa-plus-circle"></i> {{ __('site.admin.add_gallery') }}
        </a>
    </div>
</div>

<div class="apl-card">
    <div class="apl-filter-row">
        <div class="apl-filters">
            <label for="galleryLimit" class="apl-label">{{ __('site.admin.show') }}</label>
            <select id="galleryLimit" class="apl-entries-select">
                @foreach ([10, 25, 50, 100] as $opt)
                    <option value="{{ $opt }}" @selected($filterLimit == $opt)>{{ $opt }}</option>
                @endforeach
            </select>
            <span class="apl-label">{{ __('site.admin.entries') }}</span>
            <span class="apl-divider"></span>
            <select id="galleryType" class="apl-filter-select">
                <option value="">{{ __('site.admin.all_types') }}</option>
                <option value="photo" @selected($filterType === 'photo')>{{ __('site.admin.photo') }}</option>
                <option value="video" @selected($filterType === 'video')>{{ __('site.admin.video') }}</option>
            </select>
        </div>
        <div class="apl-search-wrap">
            <i class="fas fa-search"></i>
            <input type="search" id="gallerySearch" class="apl-search-input" placeholder="{{ __('site.admin.search_gallery') }}" value="{{ $filterSearch }}">
        </div>
    </div>

    <div class="apl-scroll">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ __('site.admin.image') }}</th>
                    <th>{{ __('site.admin.title') }}</th>
                    <th>{{ __('site.admin.type') }}</th>
                    <th>{{ __('site.admin.date') }}</th>
                    <th>{{ __('site.admin.sort_order') }}</th>
                    <th>{{ __('site.admin.action') }}</th>
                </tr>
            </thead>
            <tbody id="galleryTableBody">
                @if ($photos->count())
                    @foreach ($photos as $photo)
                        <tr>
                            <td>{{ $photos->firstItem() + $loop->index }}</td>
                            <td>
                                @if ($photo->thumbnail_url)
                                    <img src="{{ $photo->thumbnail_url }}" class="apl-news-thumb" alt="{{ $photo->display_title }}">
                                @else
                                    <div class="apl-news-thumb apl-news-thumb-empty"><i class="fas fa-image"></i></div>
                                @endif
                            </td>
                            <td class="apl-news-title">
                                <div class="apl-pname">{{ $photo->display_title ?: '—' }}</div>
                                @if ($photo->title_bn && $photo->title)
                                    <div class="apl-psub">{{ $photo->title_bn }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="apl-type-badge {{ $photo->type === 'video' ? 'video' : 'photo' }}">
                                    <i class="fas {{ $photo->type === 'video' ? 'fa-video' : 'fa-camera' }}"></i>
                                    {{ $photo->type === 'video' ? __('site.admin.video') : __('site.admin.photo') }}
                                </span>
                            </td>
                            <td>
                                @if ($photo->date)
                                    <div class="apl-date-text">{{ $photo->date->format('d M Y') }}</div>
                                @else
                                    <span class="apl-muted">—</span>
                                @endif
                            </td>
                            <td><span class="apl-role-badge">{{ $photo->sort_order ?? 0 }}</span></td>
                            <td>
                                <div class="apl-acts">
                                    <a href="{{ route('admin.gallery.edit', $photo) }}" class="apl-act apl-act-edit" title="{{ __('site.admin.edit') }}">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M7 7h-1a2 2 0 0 0 -2 2v9a2 2 0 0 0 2 2h9a2 2 0 0 0 2 -2v-1"/><path d="M20.385 6.585a2.1 2.1 0 0 0 -2.97 -2.97l-8.415 8.385v3h3l8.385 -8.415z"/><path d="M16 5l3 3"/></svg>
                                    </a>
                                    <form method="POST" action="{{ route('admin.gallery.destroy', $photo) }}" class="apl-act-form" onsubmit="return confirm('{{ __('site.admin.delete_confirm') }}')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="apl-act apl-act-delete" title="{{ __('site.admin.delete') }}">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 7l16 0"/><path d="M10 11l0 6"/><path d="M14 11l0 6"/><path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2 -2l1 -12"/><path d="M9 7v-3a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v3"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="7" class="apl-empty">
                            <i class="fas fa-images"></i>
                            <p>{{ __('site.admin.no_gallery') }}</p>
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>

    <div class="apl-foot">
        <div id="galleryEntriesInfo">
            <p class="apl-info">
                {{ __('site.admin.showing') }}
                <span>{{ $photos->firstItem() ?: 0 }}</span>
                {{ __('site.admin.to') }}
                <span>{{ $photos->lastItem() ?: 0 }}</span>
                {{ __('site.admin.of') }}
                <span>{{ $photos->total() }}</span>
                {{ __('site.admin.entries') }}
            </p>
        </div>
        <div id="galleryPaginationNav">
            @include('backend.partials.pagination', ['paginator' => $photos])
        </div>
    </div>
</div>

<script>
adminLiveTable({
    search: 'gallerySearch',
    triggers: ['galleryType', 'galleryLimit'],
    queryParams: [['search', 'gallerySearch'], ['type', 'galleryType']],
    limit: 'galleryLimit',
    pairs: [
        ['#galleryTableBody', '#galleryTableBody'],
        ['#galleryPaginationNav', '#galleryPaginationNav'],
        ['#galleryEntriesInfo', '#galleryEntriesInfo']
    ]
});
</script>
@endsection
