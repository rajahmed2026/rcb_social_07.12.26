@extends('backend.layout')

@section('title', __('site.admin.matches'))

@section('content')
<div class="apl-head">
    <h2 class="apl-title"><i class="fas fa-calendar-alt apl-title-ico"></i> {{ __('site.admin.matches') }}</h2>
    <nav>
        <ol class="apl-crumb">
            <li><a class="apl-crumb-link" href="{{ route('admin.dashboard') }}">{{ __('site.admin.dashboard') }} /</a></li>
            <li class="apl-crumb-current">{{ __('site.admin.matches') }}</li>
        </ol>
    </nav>
</div>

<div class="apl-tabs-row">
    <div class="apl-tabs">
        <a href="{{ route('admin.matches.index') }}" class="apl-tab active">
            <i class="fas fa-list"></i> {{ __('site.admin.manage_matches') }}
        </a>
        <a href="{{ route('admin.matches.create') }}" class="apl-tab">
            <i class="fas fa-plus-circle"></i> {{ __('site.admin.add_match') }}
        </a>
    </div>
    <div class="apl-tabs-actions">
        <a href="{{ route('admin.matches.export', request()->only(['search', 'status', 'tournament'])) }}" class="apl-exportbtn" id="mtcExport">
            <i class="fas fa-download"></i> {{ __('site.admin.export_excel') }}
        </a>
        <a href="{{ route('admin.matches.create') }}" class="apl-addbtn">
            <i class="fas fa-plus-circle"></i> {{ __('site.admin.add_match') }}
        </a>
    </div>
</div>

<div class="apl-card apl-matches-card">
    <div class="apl-filter-row">
        <div class="apl-filters">
            <label for="mtcLimit" class="apl-label">{{ __('site.admin.show') }}</label>
            <select id="mtcLimit" class="apl-entries-select">
                @foreach ([10, 25, 50, 100] as $opt)
                    <option value="{{ $opt }}" @selected($filterLimit == $opt)>{{ $opt }}</option>
                @endforeach
            </select>
            <span class="apl-label">{{ __('site.admin.entries') }}</span>
            <span class="apl-divider"></span>
            <select id="mtcStatus" class="apl-filter-select">
                <option value="">{{ __('site.admin.all_status') }}</option>
                <option value="upcoming" @selected($filterStatus === 'upcoming')>{{ __('site.admin.upcoming') }}</option>
                <option value="completed" @selected($filterStatus === 'completed')>{{ __('site.admin.completed') }}</option>
            </select>
            <select id="mtcTournament" class="apl-filter-select">
                <option value="">{{ __('site.admin.all_tournaments') }}</option>
                @foreach ($tournaments as $tournament)
                    <option value="{{ $tournament->id }}" @selected($filterTournament === (int) $tournament->id)>{{ $tournament->display_name }}</option>
                @endforeach
            </select>
        </div>
        <div class="apl-search-wrap">
            <i class="fas fa-search"></i>
            <input type="search" id="mtcSearch" class="apl-search-input" placeholder="{{ __('site.admin.search_by_name') }}" value="{{ $filterSearch }}">
        </div>
    </div>

    <div class="apl-scroll apl-matches-scroll">
        <table class="apl-matches-table">
            <thead>
                <tr>
                    <th>{{ __('site.admin.sn') }}</th>
                    <th>{{ __('site.admin.match_no') }}</th>
                    <th>{{ __('site.admin.match_name') }}</th>
                    <th>{{ __('site.admin.venue') }}</th>
                    <th>{{ __('site.admin.team') }}</th>
                    <th>{{ __('site.admin.date_time') }}</th>
                    <th>{{ __('site.admin.status') }}</th>
                    <th>{{ __('site.admin.action') }}</th>
                </tr>
            </thead>
            <tbody id="mtcTableBody">
                @if ($matches->count())
                    @foreach ($matches as $match)
                        <tr>
                            <td>{{ $matches->firstItem() + $loop->index }}</td>
                            <td>{{ $match->match_number ?: '—' }}</td>
                            <td>
                                <div class="apl-match-name">{{ $match->match_name ?: ('RCB vs ' . $match->display_opponent_name) }}</div>
                                @if ($match->status === 'completed' && $match->result_text)
                                    <div class="apl-result-text">{{ $match->result_text }}</div>
                                @endif
                            </td>
                            <td><span class="apl-venue-text">{!! collect(mb_str_split($match->venue ?: 'TBD', 25))->map(fn ($c) => e($c))->implode('<br>') !!}</span></td>
                            <td>
                                <div class="apl-team-row">
                                    <span class="apl-team-name">RCB</span>
                                    <span class="apl-vs-badge">VS</span>
                                    @if ($match->opponentTeam?->slug)
                                        <a href="{{ route('teams.profile', $match->opponentTeam->slug) }}" target="_blank" class="apl-team-name apl-team-link" title="{{ $match->display_opponent_name }}">{{ $match->display_opponent_name }}</a>
                                    @else
                                        <span class="apl-team-name">{{ $match->display_opponent_name }}</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="apl-date-text">{{ $match->match_date->format('d M Y') }}</div>
                                <div class="apl-time-text">{{ $match->match_date->format('h:i A') }}</div>
                            </td>
                            <td>
                                <span class="apl-status-badge {{ $match->status }}">
                                    <span class="status-dot {{ $match->status }}"></span>{{ ucfirst($match->status) }}
                                </span>
                            </td>
                            <td>
                                <details class="apl-action-dropdown">
                                    <summary class="apl-action-trigger" aria-label="{{ __('site.admin.action') }}" title="{{ __('site.admin.action') }}">
                                        <i class="fas fa-ellipsis-vertical" aria-hidden="true"></i>
                                    </summary>
                                    <div class="apl-action-menu-panel">
                                        <a href="{{ route('scoreboard.show', $match->scoreboard_route_key) }}" target="_blank" rel="noopener" class="apl-action-item">
                                            <i class="fas fa-eye" aria-hidden="true"></i>
                                            <span>{{ __('site.admin.view') }}</span>
                                        </a>
                                        <a href="{{ route('admin.matches.edit', $match) }}" class="apl-action-item">
                                            <i class="fas fa-pen-to-square" aria-hidden="true"></i>
                                            <span>{{ __('site.admin.edit') }}</span>
                                        </a>
                                        <form method="POST" action="{{ route('admin.matches.destroy', $match) }}" class="apl-action-menu-form" onsubmit="return confirm('{{ __('site.admin.delete_confirm') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="apl-action-item is-danger">
                                                <i class="fas fa-trash" aria-hidden="true"></i>
                                                <span>{{ __('site.admin.delete') }}</span>
                                            </button>
                                        </form>
                                    </div>
                                </details>
                            </td>
                        </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="8" class="apl-empty">
                            <i class="fas fa-calendar-alt"></i>
                            <p>{{ __('site.admin.no_data') }}</p>
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>

    <div class="apl-foot">
        <div id="mtcPaginationNav">
            @include('backend.partials.pagination', ['paginator' => $matches])
        </div>
    </div>
</div>

<script>
adminLiveTable({
    search: 'mtcSearch',
    triggers: ['mtcStatus', 'mtcTournament', 'mtcLimit'],
    queryParams: [['search', 'mtcSearch'], ['status', 'mtcStatus'], ['tournament', 'mtcTournament']],
    limit: 'mtcLimit',
    pairs: [
        ['#mtcTableBody', '#mtcTableBody'],
        ['#mtcPaginationNav', '#mtcPaginationNav']
    ],
    exportBtn: 'mtcExport',
    exportUrl: '{{ route('admin.matches.export') }}'
});
</script>
@endsection
