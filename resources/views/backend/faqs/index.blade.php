@extends('backend.layout')

@section('title', __('site.admin.faq'))

@section('content')
<div class="apl-head">
    <h2 class="apl-title"><i class="fas fa-circle-question apl-title-ico"></i> {{ __('site.admin.faq') }}</h2>
    <nav>
        <ol class="apl-crumb">
            <li><a class="apl-crumb-link" href="{{ route('admin.dashboard') }}">{{ __('site.admin.dashboard') }} /</a></li>
            <li class="apl-crumb-current">{{ __('site.admin.faq') }}</li>
        </ol>
    </nav>
</div>

<div class="apl-tabs-row">
    <div class="apl-tabs">
        <a href="{{ route('admin.faqs.index') }}" class="apl-tab active">
            <i class="fas fa-list"></i> {{ __('site.admin.manage_faqs') }}
        </a>
        <a href="{{ route('admin.faqs.create') }}" class="apl-tab">
            <i class="fas fa-plus-circle"></i> {{ __('site.admin.add_faq') }}
        </a>
    </div>
    <div class="apl-tabs-actions">
        <a href="{{ route('admin.faqs.create') }}" class="apl-addbtn">
            <i class="fas fa-plus-circle"></i> {{ __('site.admin.add_faq') }}
        </a>
    </div>
</div>

<div class="apl-card">
    <div class="apl-filter-row">
        <div class="apl-filters">
            <label for="faqLimit" class="apl-label">{{ __('site.admin.show') }}</label>
            <select id="faqLimit" class="apl-entries-select">
                @foreach ([10, 25, 50, 100] as $opt)
                    <option value="{{ $opt }}" @selected($filterLimit == $opt)>{{ $opt }}</option>
                @endforeach
            </select>
            <span class="apl-label">{{ __('site.admin.entries') }}</span>
            <span class="apl-divider"></span>
            <select id="faqStatus" class="apl-filter-select">
                <option value="">{{ __('site.admin.all_status') }}</option>
                <option value="1" @selected($filterStatus === '1')>{{ __('site.admin.active') }}</option>
                <option value="0" @selected($filterStatus === '0')>{{ __('site.admin.inactive') }}</option>
            </select>
        </div>
        <div class="apl-search-wrap">
            <i class="fas fa-search"></i>
            <input type="search" id="faqSearch" class="apl-search-input" placeholder="{{ __('site.admin.search_faqs') }}" value="{{ $filterSearch }}">
        </div>
    </div>

    <div class="apl-scroll">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ __('site.admin.question') }}</th>
                    <th>{{ __('site.admin.answer') }}</th>
                    <th>{{ __('site.admin.status') }}</th>
                    <th>{{ __('site.admin.sort_order') }}</th>
                    <th>{{ __('site.admin.action') }}</th>
                </tr>
            </thead>
            <tbody id="faqTableBody">
                @if ($faqs->count())
                    @foreach ($faqs as $faq)
                        <tr>
                            <td>{{ $faqs->firstItem() + $loop->index }}</td>
                            <td class="apl-news-title">
                                <div class="apl-pname">{{ $faq->question }}</div>
                                @if ($faq->question_bn)
                                    <div class="apl-psub">{{ $faq->question_bn }}</div>
                                @endif
                            </td>
                            <td class="apl-muted">
                                <div class="apl-excerpt">{{ \Illuminate\Support\Str::limit($faq->display_answer ?: strip_tags((string) $faq->answer), 90) }}</div>
                            </td>
                            <td>
                                @include('backend.partials.status-switch', [
                                    'statusResource' => 'faqs',
                                    'statusId' => $faq->id,
                                    'statusActive' => (bool) $faq->is_active,
                                ])
                            </td>
                            <td><span class="apl-role-badge">{{ $faq->sort_order ?? 0 }}</span></td>
                            <td>
                                <div class="apl-acts">
                                    <a href="{{ route('admin.faqs.edit', $faq) }}" class="apl-act apl-act-edit" title="{{ __('site.admin.edit') }}">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M7 7h-1a2 2 0 0 0 -2 2v9a2 2 0 0 0 2 2h9a2 2 0 0 0 2 -2v-1"/><path d="M20.385 6.585a2.1 2.1 0 0 0 -2.97 -2.97l-8.415 8.385v3h3l8.385 -8.415z"/><path d="M16 5l3 3"/></svg>
                                    </a>
                                    <form method="POST" action="{{ route('admin.faqs.destroy', $faq) }}" class="apl-act-form" onsubmit="return confirm('{{ __('site.admin.delete_confirm') }}')">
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
                        <td colspan="6" class="apl-empty">
                            <i class="fas fa-circle-question"></i>
                            <p>{{ __('site.admin.no_faqs') }}</p>
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>

    <div class="apl-foot">
        <div id="faqEntriesInfo">
            <p class="apl-info">
                {{ __('site.admin.showing') }}
                <span>{{ $faqs->firstItem() ?: 0 }}</span>
                {{ __('site.admin.to') }}
                <span>{{ $faqs->lastItem() ?: 0 }}</span>
                {{ __('site.admin.of') }}
                <span>{{ $faqs->total() }}</span>
                {{ __('site.admin.entries') }}
            </p>
        </div>
        <div id="faqPaginationNav">
            @include('backend.partials.pagination', ['paginator' => $faqs])
        </div>
    </div>
</div>

<script>
adminLiveTable({
    search: 'faqSearch',
    triggers: ['faqStatus', 'faqLimit'],
    queryParams: [['search', 'faqSearch'], ['status', 'faqStatus']],
    limit: 'faqLimit',
    pairs: [
        ['#faqTableBody', '#faqTableBody'],
        ['#faqPaginationNav', '#faqPaginationNav'],
        ['#faqEntriesInfo', '#faqEntriesInfo']
    ]
});
</script>
@endsection
