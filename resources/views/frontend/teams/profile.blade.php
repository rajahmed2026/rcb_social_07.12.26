@extends('frontend.layouts.app')

@section('title', $team['display_name'] . ' — ' . __('site.team_profile.profile'))
@section('meta_description', __('site.meta.team_profile', ['name' => $team['display_name']]))

@section('content')
    <div class="container">
        <div class="tprof-header">
            <div class="tprof-header-inner">
                <div class="tprof-logo-ring">
                    @if ($team['logo'])
                        <img src="{{ asset($team['logo']) }}" alt="{{ $team['display_name'] }}" class="tprof-logo">
                    @else
                        <div class="tprof-logo-fallback">{{ mb_strtoupper(mb_substr($team['name'], 0, 2)) }}</div>
                    @endif
                </div>
                <div class="tprof-info">
                    <h1 class="tprof-name">{{ $team['display_name'] }}
                        @if ($team['short_name'])
                            <span class="tprof-short">({{ $team['short_name'] }})</span>
                        @endif
                    </h1>
                    @if ($team['location'])
                        <p class="tprof-location">&#128205; {{ $team['location'] }}</p>
                    @endif
                </div>
            </div>
        </div>

        @php
            $noResult = max(0, $team['played'] - $team['won'] - $team['lost']);
            $winRatio = $team['played'] > 0 ? round($team['won'] / $team['played'] * 100) : 0;
        @endphp

        <div class="tprof-stats">
            <div class="tstat tstat-gray"><h3>{{ __('site.matches') }}</h3><p>{{ $team['played'] }}</p></div>
            <div class="tstat tstat-emerald"><h3>{{ __('site.team_profile.wins') }}</h3><p>{{ $team['won'] }}</p></div>
            <div class="tstat tstat-rose"><h3>{{ __('site.team_profile.losses') }}</h3><p>{{ $team['lost'] }}</p></div>
            <div class="tstat tstat-amber"><h3>{{ __('site.team_profile.no_result') }}</h3><p>{{ $noResult }}</p></div>
            <div class="tstat tstat-lime"><h3>{{ __('site.team_profile.win_ratio') }}</h3><p>{{ $winRatio }}%</p></div>
        </div>

        <div class="tprof-tabs">
            <button class="tprof-tab active" data-tab="overview">{{ __('site.team_profile.overview') }}</button>
            <button class="tprof-tab" data-tab="players">{{ __('site.players') }}</button>
            <button class="tprof-tab" data-tab="stats">{{ __('site.team_profile.statistics') }}</button>
            <button class="tprof-tab" data-tab="matches">{{ __('site.matches') }}</button>
        </div>

        <div class="tprof-panel active" id="tp-tab-overview">
            <h2>{{ __('site.team_profile.about_the_team') }}</h2>
            @php $teamLocation = $team['location'] ?: __('site.team_profile.default_location'); @endphp
            @if ($team['is_rcb'])
                <p>{{ __('site.team_profile.about_rcb', ['location' => $teamLocation]) }}</p>
            @else
                <p>{{ __('site.team_profile.about_other', ['name' => $team['display_name'], 'count' => $team['played'], 'location' => $teamLocation]) }}</p>
            @endif
        </div>

        <div class="tprof-panel" id="tp-tab-players">
            <div class="pcard-grid tp-player-grid" id="tpPlayerGrid">
                @foreach ($players as $player)
                    <div class="pcard">
                        <div class="pcard-img-wrap">
                            @if ($player->player_tag)
                                <span class="pcard-tag">{{ $player->player_tag }}</span>
                            @endif

                            <img src="{{ asset('images/logo2.png') }}" alt="" class="pcard-bg-logo" aria-hidden="true">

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
                                    <img src="{{ $player->role_icon_path }}" alt="" class="pcard-icon-img">
                                @else
                                    {{ $player->role === 'Bowler' ? '&#127919;' : ($player->role === 'Wicketkeeper' ? '&#129524;' : ($player->role === 'All-rounder' ? '&#9889;' : '&#127951;')) }}
                                @endif
                            </div>
                            <div class="pcard-name">{{ $player->display_name }}</div>
                            <span class="pcard-rolepill">{{ $player->display_role }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="tp-pagination site-pager" id="tpPlayerPager"
                 data-showing-template="{{ __('site.team_profile.showing_players') }}"
                 data-page-template="{{ __('site.team_profile.page_of') }}" hidden>
                <div class="tp-pg-summary" id="tpPgSummary"></div>
                <nav class="tp-pg-controls" id="tpPgControls" aria-label="{{ __('site.pagination') }}"></nav>
                <div class="tp-pg-page-info" id="tpPgPageInfo"></div>
                <form class="tp-pg-jump-form">
                    <input type="number" class="tp-pg-jump-input" min="1" value="1" required inputmode="numeric" aria-label="{{ __('site.pagination_go_to_page') }}">
                    <button type="submit" class="tp-pg-jump-btn">{{ __('site.pagination_go') }}</button>
                </form>
            </div>
        </div>

        <div class="tprof-panel" id="tp-tab-stats">
            @php
                $statGroups = [
                    [
                        'key' => 'batting',
                        'title' => __('site.team_profile.batting'),
                        'icon' => '&#127951;',
                        'columns' => [
                            ['title' => __('site.team_profile.most_runs'), 'icon' => '&#127942;', 'rows' => $leaders['runs']],
                            ['title' => __('site.team_profile.highest_score'), 'icon' => '&#11088;', 'rows' => $leaders['highest']],
                            ['title' => __('site.team_profile.best_batting_average'), 'icon' => '&#128202;', 'rows' => $leaders['batting_average']],
                            ['title' => __('site.team_profile.best_strike_rate'), 'icon' => '&#9889;', 'rows' => $leaders['strike_rate']],
                            ['title' => __('site.team_profile.most_hundreds'), 'icon' => '&#128175;', 'rows' => $leaders['hundreds']],
                            ['title' => __('site.team_profile.most_fifties'), 'icon' => '&#127919;', 'rows' => $leaders['fifties']],
                            ['title' => __('site.team_profile.most_nineties'), 'icon' => '&#128556;', 'rows' => $leaders['nineties']],
                            ['title' => __('site.team_profile.most_fours'), 'icon' => '&#127951;', 'rows' => $leaders['fours']],
                            ['title' => __('site.team_profile.most_sixes'), 'icon' => '&#128165;', 'rows' => $leaders['sixes']],
                            ['title' => __('site.team_profile.most_ducks'), 'icon' => '&#129414;', 'rows' => $leaders['ducks']],
                        ],
                    ],
                    [
                        'key' => 'bowling',
                        'title' => __('site.team_profile.bowling'),
                        'icon' => '&#127919;',
                        'columns' => [
                            ['title' => __('site.team_profile.most_wickets'), 'icon' => '&#127919;', 'rows' => $leaders['wickets']],
                            ['title' => __('site.team_profile.best_bowling'), 'icon' => '&#128163;', 'rows' => $leaders['best_bowling']],
                            ['title' => __('site.team_profile.best_bowling_average'), 'icon' => '&#128201;', 'rows' => $leaders['bowling_average']],
                            ['title' => __('site.team_profile.best_economy'), 'icon' => '&#128176;', 'rows' => $leaders['economy']],
                            ['title' => __('site.team_profile.best_bowling_strike_rate'), 'icon' => '&#9889;', 'rows' => $leaders['bowling_strike_rate']],
                            ['title' => __('site.team_profile.most_five_wickets'), 'icon' => '&#9995;', 'rows' => $leaders['five_wickets']],
                            ['title' => __('site.team_profile.most_wides'), 'icon' => '&#128257;', 'rows' => $leaders['wides']],
                            ['title' => __('site.team_profile.most_no_balls'), 'icon' => '&#128683;', 'rows' => $leaders['noballs']],
                        ],
                    ],
                    [
                        'key' => 'fielding',
                        'title' => __('site.team_profile.fielding'),
                        'icon' => '&#129508;',
                        'columns' => [
                            ['title' => __('site.team_profile.most_catches'), 'icon' => '&#129508;', 'rows' => $leaders['catches']],
                            ['title' => __('site.team_profile.most_run_outs'), 'icon' => '&#127939;', 'rows' => $leaders['run_outs']],
                        ],
                    ],
                ];
            @endphp
            <div class="tprof-stat-tabs" role="tablist" aria-label="{{ __('site.team_profile.statistics') }}">
                @foreach ($statGroups as $group)
                    <button type="button" role="tab" class="tprof-stat-tab {{ $loop->first ? 'active' : '' }}"
                            data-statpanel="{{ $group['key'] }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">
                        <span class="tprof-stat-tabicon">{!! $group['icon'] !!}</span>
                        {{ $group['title'] }}
                        <span class="tprof-stat-tabcount">{{ count($group['columns']) }}</span>
                    </button>
                @endforeach
            </div>

            @foreach ($statGroups as $group)
                <div class="tprof-stat-panel {{ $loop->first ? 'active' : '' }}" data-statpanel="{{ $group['key'] }}" role="tabpanel">
                    <div class="tprof-stats-cols">
                        @foreach ($group['columns'] as $column)
                            <div class="tprof-statcol">
                                <h3 data-icon="{!! $column['icon'] !!}">{{ $column['title'] }}</h3>
                                <ul class="tprof-statlist">
                                    @forelse ($column['rows'] as $row)
                                        <li data-rank="{{ $loop->iteration }}"><a href="{{ route('players.profile', $row['player']) }}">{{ $row['player']->display_name }}</a><span>{{ $row['value'] }}</span></li>
                                    @empty
                                        <li class="muted">{{ __('site.no_data') }}</li>
                                    @endforelse
                                </ul>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        <div class="tprof-panel" id="tp-tab-matches">
            <div class="tprof-matchlist" id="tpMatchList">
                @forelse ($teamMatches as $m)
                    @php
                        $selfLabel = $team['is_rcb'] ? 'RCB' : ($team['short_name'] ?: $team['display_name']);
                        $opponentLabel = $team['is_rcb'] ? $m->display_opponent_name : 'RCB';
                        $resultClass = '';
                        if ($m->status === 'completed' && $m->won !== null) {
                            $resultClass = ($team['is_rcb'] ? $m->won : ! $m->won) ? 'win' : 'loss';
                        }
                    @endphp
                    <a href="{{ route('scoreboard.show', $m->scoreboard_route_key) }}" class="tprof-matchrow">
                        <span class="tmr-matchno">{{ __('site.match') }} {{ $m->match_number }}</span>
                        <span class="tmr-teams">{{ $selfLabel }} {{ __('site.vs') }} {{ $opponentLabel }}</span>
                        <span class="tmr-date">{{ $m->match_date->translatedFormat('d M Y') }}</span>
                        <span class="tmr-result {{ $resultClass }}">
                            {{ $m->status === 'completed' ? $m->display_result_text : __('site.match_status.' . $m->status) }}
                        </span>
                    </a>
                @empty
                    <p class="muted">{{ __('site.no_matches') }}</p>
                @endforelse
            </div>
            <div class="tp-pagination site-pager" id="tpMatchPager"
                 data-showing-template="{{ __('site.team_profile.showing_matches') }}"
                 data-page-template="{{ __('site.team_profile.page_of') }}" hidden>
                <div class="tp-pg-summary"></div>
                <nav class="tp-pg-controls" aria-label="{{ __('site.pagination') }}"></nav>
                <div class="tp-pg-page-info"></div>
                <form class="tp-pg-jump-form">
                    <input type="number" class="tp-pg-jump-input" min="1" value="1" required inputmode="numeric" aria-label="{{ __('site.pagination_go_to_page') }}">
                    <button type="submit" class="tp-pg-jump-btn">{{ __('site.pagination_go') }}</button>
                </form>
            </div>
        </div>

        <p style="margin-top: 2rem; text-align: center;">
            <a href="{{ route('pages.teams') }}" class="btn btn-outline">{{ __('site.back_to_teams') }}</a>
        </p>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        function setupPager(listId, pagerId, itemSelector, perPage) {
            var list = document.getElementById(listId);
            var pager = document.getElementById(pagerId);
            if (!list || !pager) return;

            var items = Array.prototype.slice.call(list.querySelectorAll(itemSelector));
            var summary = pager.querySelector('.tp-pg-summary');
            var controls = pager.querySelector('.tp-pg-controls');
            var pageInfo = pager.querySelector('.tp-pg-page-info');
            var jumpForm = pager.querySelector('.tp-pg-jump-form');
            var jumpInput = jumpForm.querySelector('.tp-pg-jump-input');
            var showingTpl = pager.getAttribute('data-showing-template') || 'Showing :from to :to of :total';
            var pageTpl = pager.getAttribute('data-page-template') || @json(__('site.pagination_page_of'));
            var total = items.length;
            var totalPages = Math.max(1, Math.ceil(total / perPage));
            var current = 1;

            if (total <= perPage) {
                pager.hidden = true;
                return;
            }

            pager.hidden = false;

            function fill(tpl, vars) {
                return tpl.replace(/:([a-z]+)/gi, function (match, key) {
                    return Object.prototype.hasOwnProperty.call(vars, key) ? vars[key] : match;
                });
            }

            function pageWindow() {
                var pages = [];
                var start = Math.max(1, current - 2);
                var end = Math.min(totalPages, current + 2);

                if (start > 1) pages.push(1);
                if (start > 2) pages.push('dots');
                for (var p = start; p <= end; p++) pages.push(p);
                if (end < totalPages - 1) pages.push('dots');
                if (end < totalPages) pages.push(totalPages);

                return pages;
            }

            function makeButton(label, page, options) {
                var el = document.createElement('button');
                el.type = 'button';
                el.className = 'tp-page-btn' + (options && options.active ? ' active' : '');
                el.innerHTML = label;

                if (options && options.disabled) {
                    el.disabled = true;
                } else {
                    el.setAttribute('data-page', page);
                }

                return el;
            }

            function render() {
                items.forEach(function (item, i) {
                    var page = Math.floor(i / perPage) + 1;
                    item.style.display = page === current ? '' : 'none';
                });

                var from = (current - 1) * perPage + 1;
                var to = Math.min(current * perPage, total);

                summary.textContent = fill(showingTpl, { from: from, to: to, total: total });
                pageInfo.textContent = fill(pageTpl, { current: current, last: totalPages });
                jumpInput.max = totalPages;
                jumpInput.value = current;

                controls.innerHTML = '';
                controls.appendChild(makeButton('&laquo;', 1, { disabled: current === 1 }));
                controls.appendChild(makeButton('&lsaquo;', current - 1, { disabled: current === 1 }));

                pageWindow().forEach(function (p) {
                    if (p === 'dots') {
                        var dots = document.createElement('span');
                        dots.className = 'tp-page-dots';
                        dots.textContent = '\u2026';
                        controls.appendChild(dots);

                        return;
                    }

                    controls.appendChild(makeButton(String(p), p, { active: p === current }));
                });

                controls.appendChild(makeButton('&rsaquo;', current + 1, { disabled: current === totalPages }));
                controls.appendChild(makeButton('&raquo;', totalPages, { disabled: current === totalPages }));
            }

            controls.addEventListener('click', function (e) {
                var btn = e.target.closest('.tp-page-btn[data-page]');
                if (!btn) return;

                current = parseInt(btn.getAttribute('data-page'), 10);
                render();
                list.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            });

            jumpForm.addEventListener('submit', function (e) {
                e.preventDefault();
                current = parseInt(jumpInput.value, 10);
                render();
                list.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            });

            render();
        }

        setupPager('tpPlayerGrid', 'tpPlayerPager', '.pcard', 10);
        setupPager('tpMatchList', 'tpMatchPager', '.tprof-matchrow', 10);
    });
    </script>
@endsection
