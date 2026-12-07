@extends('backend.layout')

@section('title', __('site.admin.players'))

@section('content')
<div class="apl-head">
    <h2 class="apl-title"><i class="fas fa-users apl-title-ico"></i> {{ __('site.admin.players') }}</h2>
    <nav>
        <ol class="apl-crumb">
            <li><a class="apl-crumb-link" href="{{ route('admin.dashboard') }}">{{ __('site.admin.dashboard') }} /</a></li>
            <li class="apl-crumb-current">{{ __('site.admin.players') }}</li>
        </ol>
    </nav>
</div>

<div class="apl-tabs-row">
    <div class="apl-tabs">
        <a href="{{ route('admin.players.index') }}" class="apl-tab active">
            <i class="fas fa-list"></i> {{ __('site.admin.manage_players') }}
        </a>
        <a href="{{ route('admin.players.create') }}" class="apl-tab">
            <i class="fas fa-plus-circle"></i> {{ __('site.admin.add_player') }}
        </a>
    </div>
    <div class="apl-tabs-actions">
        <a href="{{ route('admin.players.export', request()->only(['search', 'role', 'status', 'team'])) }}" class="apl-exportbtn" id="aplExport">
            <i class="fas fa-download"></i> {{ __('site.admin.export_excel') }}
        </a>
        <a href="{{ route('admin.players.create') }}" class="apl-addbtn">
            <i class="fas fa-plus-circle"></i> {{ __('site.admin.add_player') }}
        </a>
    </div>
</div>

<div class="apl-card">
    <div class="apl-filter-row">
        <div class="apl-filters">
            <label for="aplLimit" class="apl-label">{{ __('site.admin.show') }}</label>
            <select id="aplLimit" class="apl-entries-select">
                @foreach ([10, 25, 50, 100] as $opt)
                    <option value="{{ $opt }}" @selected($filterLimit == $opt)>{{ $opt }}</option>
                @endforeach
            </select>
            <span class="apl-label">{{ __('site.admin.entries') }}</span>
            <span class="apl-divider"></span>
            <select id="aplRole" class="apl-filter-select">
                <option value="">{{ __('site.admin.all_roles') }}</option>
                @foreach (['Batsman', 'Bowler', 'All-rounder', 'Wicketkeeper', 'Captain', 'Vice Captain'] as $opt)
                    <option value="{{ $opt }}" @selected($filterRole === $opt)>{{ $opt }}</option>
                @endforeach
            </select>
            <select id="aplTeam" class="apl-filter-select">
                <option value="">{{ __('site.admin.all_teams') }}</option>
                @foreach ($teams as $team)
                    <option value="{{ $team->id }}" @selected($filterTeam === (int) $team->id)>{{ $team->display_name }}</option>
                @endforeach
            </select>
            <select id="aplStatus" class="apl-filter-select">
                <option value="">{{ __('site.admin.all_status') }}</option>
                <option value="1" @selected($filterStatus === '1')>{{ __('site.admin.active') }}</option>
                <option value="0" @selected($filterStatus === '0')>{{ __('site.admin.inactive') }}</option>
            </select>
        </div>
        <div class="apl-search-wrap">
            <i class="fas fa-search"></i>
            <input type="search" id="aplSearch" class="apl-search-input" placeholder="{{ __('site.admin.search_by_name') }}" value="{{ $filterSearch }}">
        </div>
    </div>

    <div class="apl-scroll">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ __('site.admin.image') }}</th>
                    <th>{{ __('site.admin.name_en') }}</th>
                    <th>{{ __('site.admin.name_bn') }}</th>
                    <th class="apl-player-middle-col">{{ __('site.admin.dob') }}</th>
                    <th class="apl-player-middle-col">{{ __('site.admin.playing_role') }}</th>
                    <th class="apl-player-toggle-col">{{ __('site.admin.status') }}</th>
                    <th class="apl-player-toggle-col">Frontend Show</th>
                    <th>{{ __('site.admin.action') }}</th>
                </tr>
            </thead>
            <tbody id="aplTableBody">
                @if ($players->count())
                    @foreach ($players as $player)
                        <tr>
                            <td>{{ $players->firstItem() + $loop->index }}</td>
                            <td>
                                <div class="apl-avatar-wrap">
                                    @if ($player->photo)
                                        <img src="{{ asset($player->photo) }}" class="apl-avatar" alt="{{ $player->name }}">
                                    @else
                                        <div class="apl-avatar-placeholder"><i class="fas fa-user"></i></div>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="apl-pname">{{ $player->name }}</div>
                                @if ($player->player_tag)
                                    <div class="apl-psub">{{ $player->player_tag }}</div>
                                @elseif ($player->jersey_number)
                                    <div class="apl-psub">#{{ $player->jersey_number }}</div>
                                @endif
                            </td>
                            <td class="apl-muted">{{ $player->name_bn ?: '—' }}</td>
                            <td class="apl-muted apl-player-middle-col">{{ $player->date_of_birth?->format('d M Y') ?: '—' }}</td>
                            <td class="apl-player-middle-col"><span class="apl-role-badge">{{ $player->role }}</span></td>
                            <td class="apl-player-toggle-col">
                                @include('backend.partials.status-switch', [
                                    'statusResource' => 'players',
                                    'statusId' => $player->id,
                                    'statusActive' => (bool) $player->status,
                                ])
                            </td>
                            <td class="apl-player-toggle-col">
                                @include('backend.partials.status-switch', [
                                    'statusResource' => 'player-frontend',
                                    'statusId' => $player->id,
                                    'statusActive' => (bool) $player->frontend_show,
                                    'statusActiveLabel' => 'Show',
                                    'statusInactiveLabel' => 'Not Show',
                                ])
                            </td>
                            <td>
                                <details class="apl-action-dropdown">
                                    <summary class="apl-action-trigger" aria-label="{{ __('site.admin.action') }}" title="{{ __('site.admin.action') }}">
                                        <i class="fas fa-ellipsis-vertical" aria-hidden="true"></i>
                                    </summary>
                                    <div class="apl-action-menu-panel">
                                        <a href="{{ route('players.profile', $player) }}" target="_blank" rel="noopener" class="apl-action-item">
                                            <i class="fas fa-eye" aria-hidden="true"></i>
                                            <span>{{ __('site.admin.view') }}</span>
                                        </a>
                                        <a href="{{ route('admin.players.edit', $player) }}" class="apl-action-item">
                                            <i class="fas fa-pen-to-square" aria-hidden="true"></i>
                                            <span>{{ __('site.admin.edit') }}</span>
                                        </a>
                                        <form method="POST" action="{{ route('admin.players.destroy', $player) }}" class="apl-action-menu-form" onsubmit="return confirm('{{ __('site.admin.delete_confirm') }}')">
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
                        <td colspan="9" class="apl-empty">
                            <i class="fas fa-users"></i>
                            <p>{{ __('site.admin.no_players') }}</p>
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>

    <div class="apl-foot">
        <div id="aplEntriesInfo">
            <p class="apl-info">
                {{ __('site.admin.showing') }}
                <span>{{ $players->firstItem() ?: 0 }}</span>
                {{ __('site.admin.to') }}
                <span>{{ $players->lastItem() ?: 0 }}</span>
                {{ __('site.admin.of') }}
                <span>{{ $players->total() }}</span>
                {{ __('site.admin.entries') }}
            </p>
        </div>
        <div id="aplPaginationNav">
            @include('backend.partials.pagination', ['paginator' => $players])
        </div>
    </div>
</div>

<script>
adminLiveTable({
    search: 'aplSearch',
    triggers: ['aplRole', 'aplStatus', 'aplTeam', 'aplLimit'],
    queryParams: [['search', 'aplSearch'], ['role', 'aplRole'], ['status', 'aplStatus'], ['team', 'aplTeam']],
    limit: 'aplLimit',
    pairs: [
        ['#aplTableBody', '#aplTableBody'],
        ['#aplPaginationNav', '#aplPaginationNav'],
        ['#aplEntriesInfo', '#aplEntriesInfo']
    ],
    exportBtn: 'aplExport',
    exportUrl: '{{ route('admin.players.export') }}'
});

document.addEventListener('click', function (event) {
    document.querySelectorAll('.apl-action-dropdown[open]').forEach(function (menu) {
        if (!menu.contains(event.target)) menu.open = false;
    });
});

document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') return;

    document.querySelectorAll('.apl-action-dropdown[open]').forEach(function (menu) {
        menu.open = false;
        menu.querySelector('summary').focus();
    });
});
</script>
@endsection
