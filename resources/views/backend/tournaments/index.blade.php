@extends('backend.layout')

@section('title', __('site.admin.tournaments'))

@section('content')
<div class="apl-head">
    <h2 class="apl-title"><i class="fas fa-trophy apl-title-ico"></i> {{ __('site.admin.tournaments') }}</h2>
    <nav>
        <ol class="apl-crumb">
            <li><a class="apl-crumb-link" href="{{ route('admin.dashboard') }}">{{ __('site.admin.dashboard') }} /</a></li>
            <li class="apl-crumb-current">{{ __('site.admin.tournaments') }}</li>
        </ol>
    </nav>
</div>

<div class="apl-tabs-row">
    <div class="apl-tabs">
        <a href="{{ route('admin.tournaments.index') }}" class="apl-tab active">
            <i class="fas fa-list"></i> {{ __('site.admin.manage_tournaments') }}
        </a>
        <a href="{{ route('admin.tournaments.create') }}" class="apl-tab">
            <i class="fas fa-plus-circle"></i> {{ __('site.admin.add_tournament') }}
        </a>
    </div>
    <a href="{{ route('admin.tournaments.create') }}" class="apl-addbtn">
        <i class="fas fa-plus-circle"></i> {{ __('site.admin.add_tournament') }}
    </a>
</div>

<div class="apl-card">
    <div class="apl-filter-row">
        <div class="apl-filters">
            <label for="trnLimit" class="apl-label">{{ __('site.admin.show') }}</label>
            <select id="trnLimit" class="apl-entries-select">
                @foreach ([10, 25, 50, 100] as $opt)
                    <option value="{{ $opt }}" @selected($filterLimit == $opt)>{{ $opt }}</option>
                @endforeach
            </select>
            <span class="apl-label">{{ __('site.admin.entries') }}</span>
            <span class="apl-divider"></span>
            <select id="trnStatus" class="apl-filter-select">
                <option value="">{{ __('site.admin.all_status') }}</option>
                <option value="1" @selected($filterStatus === '1')>{{ __('site.admin.active') }}</option>
                <option value="0" @selected($filterStatus === '0')>{{ __('site.admin.inactive') }}</option>
            </select>
        </div>
        <div class="apl-search-wrap">
            <i class="fas fa-search"></i>
            <input type="search" id="trnSearch" class="apl-search-input" placeholder="{{ __('site.admin.search_by_name') }}" value="{{ $filterSearch }}">
        </div>
    </div>

    <div class="apl-scroll">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ __('site.admin.name_en') }}</th>
                    <th>{{ __('site.admin.name_bn') }}</th>
                    <th>{{ __('site.admin.sort_order') }}</th>
                    <th>{{ __('site.admin.status') }}</th>
                    <th>{{ __('site.admin.action') }}</th>
                </tr>
            </thead>
            <tbody id="trnTableBody">
                @if ($tournaments->count())
                    @foreach ($tournaments as $tournament)
                        <tr>
                            <td>{{ $tournaments->firstItem() + $loop->index }}</td>
                            <td>
                                <div class="apl-pname">{{ $tournament->name }}</div>
                            </td>
                            <td class="apl-muted">{{ $tournament->name_bn ?: '—' }}</td>
                            <td class="apl-muted">{{ $tournament->sort_order }}</td>
                            <td>
                                @include('backend.partials.status-switch', [
                                    'statusResource' => 'tournaments',
                                    'statusId' => $tournament->id,
                                    'statusActive' => (bool) $tournament->is_active,
                                ])
                            </td>
                            <td>
                                <div class="apl-acts">
                                    <a href="{{ route('admin.tournaments.edit', $tournament) }}" class="apl-act apl-act-edit" title="{{ __('site.admin.edit') }}">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M7 7h-1a2 2 0 0 0 -2 2v9a2 2 0 0 0 2 2h9a2 2 0 0 0 2 -2v-1"/><path d="M20.385 6.585a2.1 2.1 0 0 0 -2.97 -2.97l-8.415 8.385v3h3l8.385 -8.415z"/><path d="M16 5l3 3"/></svg>
                                    </a>
                                    <form method="POST" action="{{ route('admin.tournaments.destroy', $tournament) }}" class="apl-act-form" onsubmit="return confirm('{{ __('site.admin.delete_confirm') }}')">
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
                            <i class="fas fa-trophy"></i>
                            <p>{{ __('site.admin.no_data') }}</p>
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>

    <div class="apl-foot">
        <div id="trnEntriesInfo">
            <p class="apl-info">
                {{ __('site.admin.showing') }}
                <span>{{ $tournaments->firstItem() ?: 0 }}</span>
                {{ __('site.admin.to') }}
                <span>{{ $tournaments->lastItem() ?: 0 }}</span>
                {{ __('site.admin.of') }}
                <span>{{ $tournaments->total() }}</span>
                {{ __('site.admin.entries') }}
            </p>
        </div>
        <div id="trnPaginationNav">
            @include('backend.partials.pagination', ['paginator' => $tournaments])
        </div>
    </div>
</div>

<script>
adminLiveTable({
    search: 'trnSearch',
    triggers: ['trnStatus', 'trnLimit'],
    queryParams: [['search', 'trnSearch'], ['status', 'trnStatus']],
    limit: 'trnLimit',
    pairs: [
        ['#trnTableBody', '#trnTableBody'],
        ['#trnPaginationNav', '#trnPaginationNav'],
        ['#trnEntriesInfo', '#trnEntriesInfo']
    ]
});
</script>
@endsection
