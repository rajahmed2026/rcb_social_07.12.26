@extends('frontend.layouts.app')

@section('title', __('site.match') . '-' . $match->match_number . ': ' . $match->display_match_name)
@section('meta_description', __('site.meta.match', ['number' => $match->match_number, 'name' => $match->display_match_name]))

@php
    $sbSplitScore = function (?string $score): array {
        if (!$score || $score === '-') {
            return [null, null];
        }

        $parts = explode('-', $score, 2);

        return [$parts[0], $parts[1] ?? null];
    };

    $sbBallChips = function (?string $seq): string {
        $seq = trim((string) $seq);

        if ($seq === '') {
            return '';
        }

        $out = [];

        foreach (preg_split('/\s+/', $seq) as $token) {
            $spans = [];

            foreach (explode('+', $token) as $chunk) {
                $c = strtolower($chunk);

                if (str_contains($c, 'wd')) {
                    $cls = 'bb-wd';
                } elseif ($c === 'n' || str_contains($c, 'nb')) {
                    $cls = 'bb-nb';
                } elseif (str_contains($c, 'lb')) {
                    $cls = 'bb-lb';
                } elseif ($c === 'l' || str_ends_with($c, 'l')) {
                    $cls = 'bb-lb';
                } elseif ($c === 'b' || str_ends_with($c, 'b')) {
                    $cls = 'bb-b';
                } elseif (str_contains($c, 'w')) {
                    $cls = 'bb-w';
                } elseif ($c === '0') {
                    $cls = 'bb-dot';
                } elseif (in_array($c, ['1', '2', '3', '4', '5', '6'], true)) {
                    $cls = 'bb-r' . $c;
                } else {
                    $cls = 'bb-r';
                }

                $spans[] = '<span class="bb-chip ' . $cls . '">' . e($chunk) . '</span>';
            }

            $out[] = implode('', $spans);
        }

        return implode('', $out);
    };

    [$rcbRuns, $rcbWickets] = $sbSplitScore($match->rcb_score);
    [$oppRuns, $oppWickets] = $sbSplitScore($match->opponent_score);

    $flags = $scorecard['flags'];
    $hasLiveScore = $match->status === 'live';
    $liveOvers = $liveState['overs'] ?? [];
    $rcbTeamName = __('site.rcb_team_name');

    $matchFull = __('site.match') . '-' . $match->match_number . ': ' . $match->display_match_name;

    $rcbInnings = !empty($scorecard['rcb']) ? $scorecard['rcb'] : null;
    $oppInnings = !empty($scorecard['opponent']) ? $scorecard['opponent'] : null;
    $hasSummaryCards = $rcbInnings !== null && $oppInnings !== null;
    $hasScorecard = $rcbInnings !== null || $oppInnings !== null;
    $hasOvers = $flags['commentary'] || !empty($liveOvers);

    $tabDefs = [
        ['matchinfo', '&#8505;&#65039;', __('site.tabs.info'), true],
        ['live', '&#128225;', __('site.tabs.live'), $hasLiveScore],
        ['summary', '&#128202;', __('site.tabs.summary'), $flags['result'] || $match->status === 'completed'],
        ['scorecard', '&#128203;', __('site.tabs.scorecard'), $hasScorecard],
        ['squad', '&#128101;', __('site.tabs.squad'), $flags['squad']],
        ['commentary', '&#127951;', __('site.tabs.overs'), $hasOvers],
    ];

    $tabs = array_values(array_filter($tabDefs, fn ($t) => $t[3]));
    $activeTab = $match->status === 'live'
        ? 'live'
        : ($match->status === 'completed'
            ? 'summary'
            : ($match->status === 'upcoming'
                ? (!empty($flags['squad']) ? 'squad' : 'matchinfo')
                : ($flags['result'] ? 'summary' : ($hasScorecard ? 'scorecard' : ($hasOvers ? 'commentary' : 'matchinfo')))));

    $rcbTeamSlug = 'real-challenger-boys';
    $oppTeamSlug = \Illuminate\Support\Str::slug($match->opponent_name);

    $summaryCards = [];
    if ($hasSummaryCards) {
        $summaryTeams = [
            ['key' => 'rcb', 'name' => $rcbTeamName],
            ['key' => 'opponent', 'name' => $match->display_opponent_name],
        ];

        foreach ($summaryTeams as $t) {
            $inn = $scorecard[$t['key']];

            $topBat = collect($inn['batting'])
                ->sortByDesc('runs')
                ->take(3)
                ->values()
                ->map(fn ($b) => $b + ['notOut' => str_starts_with(strtolower($b['dismissal']), 'not out')]);

            $topBowl = collect($inn['bowling'])
                ->sort(fn ($a, $b) => [$b['wickets'], $a['runs']] <=> [$a['wickets'], $b['runs']])
                ->take(3)
                ->values();

            $summaryCards[] = [
                'name' => $t['name'],
                'slug' => $t['key'] === 'rcb' ? $rcbTeamSlug : $oppTeamSlug,
                'score' => $inn['total'],
                'wickets' => $inn['wickets'],
                'overs' => $inn['overs'],
                'batting' => $topBat,
                'bowling' => $topBowl,
            ];
        }
    }
@endphp

@push('head')
    @php
        $eventStatus = match ($match->status) {
            'live' => 'https://schema.org/EventInProgress',
            'upcoming' => 'https://schema.org/EventScheduled',
            'completed' => 'https://schema.org/EventCompleted',
            'abandoned' => 'https://schema.org/EventCancelled',
            default => null,
        };
        $eventData = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'SportsEvent',
            'name' => $matchFull,
            'description' => __('site.meta.match', ['number' => $match->match_number, 'name' => $matchFull]),
            'url' => route('scoreboard.show', $match->scoreboard_route_key),
            'startDate' => $match->match_date?->toAtomString(),
            'eventStatus' => $eventStatus,
            'sport' => 'Cricket',
            'homeTeam' => ['@type' => 'SportsTeam', 'name' => $rcbTeamName],
            'awayTeam' => ['@type' => 'SportsTeam', 'name' => $match->display_opponent_name],
            'location' => $match->venue ? ['@type' => 'Place', 'name' => $match->venue] : null,
            'organizer' => ['@type' => 'Organization', 'name' => __('site.brand'), 'url' => url('/')],
        ], static fn ($value) => $value !== null);
    @endphp
    <script type="application/ld+json">
        {!! json_encode($eventData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
    </script>
@endpush

@section('content')
    <div class="container">
        <div class="sb-card{{ $activeTab === 'live' ? ' sb-card-live-hidden' : '' }}" id="sbMatchCard">
            @if ($match->status === 'live' && $match->liveScoreSession && $match->liveScoreSession->status !== 'setup')
                <div class="sb-live-cta">
                    <a href="{{ route('live-score.show', $match->scoreboard_route_key) }}"><i class="fas fa-broadcast-tower"></i> {{ __('site.live_score.public_view') }}</a>
                </div>
            @endif
            <div class="sb-topline"><span class="sb-matchname">{{ $matchFull }}</span></div>
            <div class="sb-topline"><span class="sb-date">{{ $match->match_date->translatedFormat('M d, Y') }} &bull; {{ $match->match_date->translatedFormat('h:i A') }}</span></div>
            <div class="sb-topline"><span class="sb-venue">{{ $match->venue ?: __('site.match_info.venue_not_set') }}</span></div>
            @if ($match->status === 'completed' && $match->toss_winner_id)
                <div class="sb-topline"><span class="sb-toss">{{ __('site.match_info.toss_line', ['team' => $match->tossWinner?->display_name ?? '-', 'opted' => $match->toss_elected === 'bowl' ? __('site.match_info.bowl') : __('site.match_info.bat')]) }}</span></div>
            @endif

            <div class="sb-names">
                <a href="{{ route('teams.profile', $rcbTeamSlug) }}" class="sb-name sb-name-right">{{ $rcbTeamName }}</a>
                <div class="sb-vs"><span>{{ __('site.vs') }}</span></div>
                <a href="{{ route('teams.profile', $oppTeamSlug) }}" class="sb-name sb-name-left">{{ $match->display_opponent_name }}</a>
            </div>

            <div class="sb-columns">
                <div class="sb-team">
                    <div class="sb-logo-row">
                        <img src="{{ $match->rcb_logo_url }}" alt="{{ $rcbTeamName }}" class="sb-logo">
                    </div>
                    <a class="sb-teamname" href="{{ route('teams.profile', $rcbTeamSlug) }}">{{ $rcbTeamName }}</a>
                    <div class="sb-score">
                        @if ($rcbRuns !== null)
                            {{ $rcbRuns }}@if ($rcbWickets !== null)<span class="sb-score-w">-{{ $rcbWickets }}</span>@endif
                        @else
                            -
                        @endif
                    </div>
                    @if (filled($match->rcb_score) && filled($match->rcb_overs))
                        <div class="sb-overs">{{ $match->rcb_overs }} {{ __('site.scorecard.overs_short') }}</div>
                    @endif
                </div>

                <div class="sb-result">
                    <div class="sb-result-label">{{ __('site.match_info.result') }}</div>
                    @if ($match->status === 'completed' && $match->display_result_text)
                        <div class="sb-result-text {{ $match->won ? '' : 'sb-result-lost' }}">{{ $match->display_result_text }}</div>
                    @else
                        <div class="sb-result-text sb-result-pending">-</div>
                    @endif
                    <div class="sb-divider"></div>
                    @if ($match->status === 'completed' && $match->playerOfMatch)
                        <div class="sb-pom">
                            <span class="sb-pom-label">&#127942; {{ __('site.match_info.player_of_match') }}</span>
                            <a href="{{ route('players.profile', $match->playerOfMatch) }}" class="sb-pom-link">{{ $match->playerOfMatch->display_name }}</a>
                        </div>
                    @endif
                </div>

                <div class="sb-team">
                    <div class="sb-logo-row">
                        @if ($match->opponent_logo_url)
                            <img src="{{ $match->opponent_logo_url }}" alt="{{ $match->display_opponent_name }}" class="sb-logo">
                        @else
                            <div class="sb-logo-fallback">{{ strtoupper(substr($match->opponent_short_name ?: $match->opponent_name, 0, 2)) }}</div>
                        @endif
                    </div>
                    <a class="sb-teamname" href="{{ route('teams.profile', $oppTeamSlug) }}">{{ $match->display_opponent_name }}</a>
                    <div class="sb-score">
                        @if ($oppRuns !== null)
                            {{ $oppRuns }}@if ($oppWickets !== null)<span class="sb-score-w">-{{ $oppWickets }}</span>@endif
                        @else
                            -
                        @endif
                    </div>
                    @if (filled($match->opponent_score) && filled($match->opponent_overs))
                        <div class="sb-overs">{{ $match->opponent_overs }} {{ __('site.scorecard.overs_short') }}</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="sb-tabs-card">
            <div class="sb-tabs">
                @foreach ($tabs as $tab)
                    <button class="sb-tab-btn{{ $tab[0] === $activeTab ? ' active' : '' }}" data-tab="{{ $tab[0] }}" aria-controls="sb-tab-{{ $tab[0] }}" aria-selected="{{ $tab[0] === $activeTab ? 'true' : 'false' }}">{!! $tab[1] !!} {{ $tab[2] }}</button>
                @endforeach
            </div>
        </div>

        <div class="sb-content-card">
            @if ($tabDefs[1][3])
            <div class="sb-tab-content{{ $activeTab === 'live' ? ' active' : '' }}" id="sb-tab-live">
                @include('frontend.scoreboard.live-tab', ['liveState' => $liveState])
            </div>
            @endif

            @if ($tabDefs[2][3])
            <div class="sb-tab-content{{ $activeTab === 'summary' ? ' active' : '' }}" id="sb-tab-summary">
                @if ($hasSummaryCards)
                    @foreach ($summaryCards as $card)
                        <div class="sum-card">
                            <div class="sum-head">
                                <a class="sum-team" href="{{ route('teams.profile', $card['slug']) }}">{{ $card['name'] }}</a>
                                <span class="sum-score">{{ $card['score'] }}-{{ $card['wickets'] }} <small>({{ $card['overs'] }} {{ __('site.scorecard.overs_short') }})</small></span>
                            </div>
                            <div class="sum-body">
                                <div>
                                    @foreach ($card['batting'] as $b)
                                        <div class="sum-row">
                                            @if ($b['id'] ?? null)
                                                <a href="{{ route('players.profile', \Illuminate\Support\Str::slug($b['name'])) }}" class="sum-name">{{ $b['name'] }}</a>
                                            @else
                                                <span class="sum-name">{{ $b['name'] }}</span>
                                            @endif
                                            <span class="sum-fig">{{ $b['runs'] }}{{ $b['notOut'] ? '*' : '' }} <small>({{ $b['balls'] }})</small></span>
                                        </div>
                                    @endforeach
                                </div>
                                <div>
                                    @foreach ($card['bowling'] as $bo)
                                        <div class="sum-row">
                                            @if ($bo['id'])
                                                <a href="{{ route('players.profile', \Illuminate\Support\Str::slug($bo['name'])) }}" class="sum-name sum-bowler-name">{{ $bo['name'] }}</a>
                                            @else
                                                <span class="sum-name sum-bowler-name">{{ $bo['name'] }}</span>
                                            @endif
                                            <span class="sum-fig">{{ $bo['wickets'] }}-{{ $bo['runs'] }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach
                @else
                    <div class="sb-summary">
                        <div class="sb-sum-block">
                            <div class="sb-sum-head">
                                <span>{{ $rcbTeamName }}</span>
                                <span class="sb-sum-score">{{ $match->rcb_score ?? '-' }}{{ $match->rcb_overs ? ' (' . $match->rcb_overs . ')' : '' }}</span>
                            </div>
                            <div class="sb-sum-row"><span>{{ __('site.scorecard.overs') }}</span><span>{{ $match->rcb_overs ?? '-' }}</span></div>
                            <div class="sb-sum-row"><span>{{ __('site.match_info.match') }}</span><span>{{ $match->format }}</span></div>
                            @if ($match->tournament)
                                <div class="sb-sum-row"><span>{{ __('site.match_info.tournament') }}</span><span>{{ $match->tournament->display_name }}</span></div>
                            @endif
                        </div>
                        <div class="sb-sum-block">
                            <div class="sb-sum-head">
                                <span>{{ $match->display_opponent_name }}</span>
                                <span class="sb-sum-score">{{ $match->opponent_score ?? '-' }}{{ $match->opponent_overs ? ' (' . $match->opponent_overs . ')' : '' }}</span>
                            </div>
                            <div class="sb-sum-row"><span>{{ __('site.scorecard.overs') }}</span><span>{{ $match->opponent_overs ?? '-' }}</span></div>
                            <div class="sb-sum-row"><span>{{ __('site.match_info.result') }}</span><span>{{ $match->display_result_text ?: __('site.match_status.' . $match->status) }}</span></div>
                        </div>
                    </div>
                @endif
            </div>
            @endif

            @if ($tabDefs[3][3])
            <div class="sb-tab-content{{ $activeTab === 'scorecard' ? ' active' : '' }}" id="sb-tab-scorecard">
                @if ($rcbInnings || $oppInnings)
                    @if ($rcbInnings && $oppInnings)
                    <div class="score-subtabs">
                        <div class="subtab-pair">
                            <button class="score-subtab-btn active" data-innings="rcb">{{ $rcbTeamName }}</button>
                            <button class="score-subtab-btn" data-innings="opp">{{ $match->display_opponent_name }}</button>
                        </div>
                    </div>
                    @endif

                    @if ($rcbInnings)
                    <div class="scorecard-innings active" id="innings-rcb">
                        @include('frontend.scoreboard.innings', [
                            'innings' => $rcbInnings,
                            'teamName' => $rcbTeamName,
                            'teamSlug' => $rcbTeamSlug,
                        ])
                    </div>
                    @endif

                    @if ($oppInnings)
                    <div class="scorecard-innings{{ $rcbInnings ? '' : ' active' }}" id="innings-opp">
                        @include('frontend.scoreboard.innings', [
                            'innings' => $oppInnings,
                            'teamName' => $match->display_opponent_name,
                            'teamSlug' => $oppTeamSlug,
                        ])
                    </div>
                    @endif
                @endif
            </div>
            @endif

            @if ($tabDefs[4][3])
            <div class="sb-tab-content{{ $activeTab === 'squad' ? ' active' : '' }}" id="sb-tab-squad">
                @php
                    $rcbSquad = $scorecard['squads']['rcb'] ?? [];
                    $oppSquad = $scorecard['squads']['opponent'] ?? [];
                @endphp
                @if ($rcbSquad || $oppSquad)
                    @if ($rcbSquad && $oppSquad)
                    <div class="squad-subtabs">
                        <div class="subtab-pair">
                            <button class="squad-subtab-btn active" data-squad="rcb">{{ $rcbTeamName }}</button>
                            <button class="squad-subtab-btn" data-squad="opp">{{ $match->display_opponent_name }}</button>
                        </div>
                    </div>
                    @endif

                    @if ($rcbSquad)
                    <div class="squad-content active" id="squad-rcb">
                        <div class="table-scroll">
                            <table class="squad-table">
                                <thead>
                                    <tr>
                                        <th>{{ __('site.squad.player') }}</th>
                                        <th>{{ __('site.matches') }}</th>
                                        <th>{{ __('site.squad.innings') }}</th>
                                        <th>{{ __('site.runs') }}</th>
                                        <th>{{ __('site.squad.average') }}</th>
                                        <th>{{ __('site.squad.highest_score') }}</th>
                                        <th>{{ __('site.squad.sr') }}</th>
                                        <th>{{ __('site.squad.fifties') }}</th>
                                        <th>{{ __('site.squad.hundreds') }}</th>
                                        <th>{{ __('site.scorecard.wickets') }}</th>
                                        <th>{{ __('site.squad.economy') }}
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($scorecard['squads']['rcb'] as $p)
                                        <tr>
                                            <td>
                                                <div class="squad-player-cell">
                                                    @if ($p['photo'])
                                                        <img src="{{ $p['photo'] }}" alt="{{ $p['name'] }}" class="squad-photo">
                                                    @else
                                                        <span class="squad-photo squad-photo-fallback">{{ mb_strtoupper(mb_substr($p['name'], 0, 1)) }}</span>
                                                    @endif
                                                    @if ($p['id'])
                                                        <a href="{{ route('players.profile', \Illuminate\Support\Str::slug($p['name'])) }}" class="player-name-link">{{ $p['name'] }}</a>
                                                    @else
                                                        <span class="player-name-link">{{ $p['name'] }}</span>
                                                    @endif
                                                    @if (($p['squad_type'] ?? 'playing') === 'extra')
                                                        <span class="squad-extra-tag">{{ ($p['position'] === 12 ? '12th' : ($p['position'] === 13 ? '13th' : '14th')) }} Man</span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td>{{ $p['matches'] }}</td>
                                            <td>{{ $p['innings'] }}</td>
                                            <td class="t-bold">{{ $p['runs'] }}</td>
                                            <td>{{ $p['avg'] }}</td>
                                            <td>{{ $p['hs'] }}</td>
                                            <td>{{ $p['bat_sr'] }}</td>
                                            <td>{{ $p['fifties'] }}</td>
                                            <td>{{ $p['hundreds'] }}</td>
                                            <td class="t-teal">{{ $p['wickets'] }}</td>
                                            <td>{{ $p['economy'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @endif

                    @if ($oppSquad)
                    <div class="squad-content{{ $rcbSquad ? '' : ' active' }}" id="squad-opp">
                        <div class="table-scroll">
                            <table class="squad-table">
                                <thead>
                                    <tr>
                                        <th>{{ __('site.squad.player') }}</th>
                                        <th>{{ __('site.matches') }}</th>
                                        <th>{{ __('site.squad.innings') }}</th>
                                        <th>{{ __('site.runs') }}</th>
                                        <th>{{ __('site.squad.average') }}</th>
                                        <th>{{ __('site.squad.highest_score') }}</th>
                                        <th>{{ __('site.squad.sr') }}</th>
                                        <th>{{ __('site.squad.fifties') }}</th>
                                        <th>{{ __('site.squad.hundreds') }}</th>
                                        <th>{{ __('site.scorecard.wickets') }}</th>
                                        <th>{{ __('site.squad.economy') }}
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($oppSquad as $p)
                                        <tr>
                                            <td>
                                                <div class="squad-player-cell">
                                                    @if ($p['photo'])
                                                        <img src="{{ $p['photo'] }}" alt="{{ $p['name'] }}" class="squad-photo">
                                                    @else
                                                        <span class="squad-photo squad-photo-fallback">{{ mb_strtoupper(mb_substr($p['name'], 0, 1)) }}</span>
                                                    @endif
                                                    @if ($p['id'])
                                                        <a href="{{ route('players.profile', \Illuminate\Support\Str::slug($p['name'])) }}" class="player-name-link">{{ $p['name'] }}</a>
                                                    @else
                                                        <span class="player-name-link">{{ $p['name'] }}</span>
                                                    @endif
                                                    @if (($p['squad_type'] ?? 'playing') === 'extra')
                                                        <span class="squad-extra-tag">{{ ($p['position'] === 12 ? '12th' : ($p['position'] === 13 ? '13th' : '14th')) }} Man</span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td>{{ $p['matches'] }}</td>
                                            <td>{{ $p['innings'] }}</td>
                                            <td class="t-bold">{{ $p['runs'] }}</td>
                                            <td>{{ $p['avg'] }}</td>
                                            <td>{{ $p['hs'] }}</td>
                                            <td>{{ $p['bat_sr'] }}</td>
                                            <td>{{ $p['fifties'] }}</td>
                                            <td>{{ $p['hundreds'] }}</td>
                                            <td class="t-teal">{{ $p['wickets'] }}</td>
                                            <td>{{ $p['economy'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @endif
                @endif
            </div>
            @endif

            @if ($tabDefs[0][3])
            <div class="sb-tab-content{{ $activeTab === 'matchinfo' ? ' active' : '' }}" id="sb-tab-matchinfo">
                @php
                    $infoSquads = $scorecard['info_squads'] ?? [];
                    $infoStatus = match ($match->status) {
                        'live' => __('site.live_score.live'),
                        'completed' => __('site.live_score.completed'),
                        'upcoming' => __('site.upcoming'),
                        default => __('site.match_status.' . $match->status),
                    };
                    $tossInfo = $match->tossWinner && $match->toss_elected
                        ? __('site.match_info.toss_line', [
                            'team' => $match->tossWinner->display_name,
                            'opted' => $match->toss_elected === 'bowl' ? __('site.match_info.bowl') : __('site.match_info.bat'),
                        ])
                        : null;
                    $infoFacts = [
                        [__('site.match_info.match'), $matchFull],
                        [__('site.match_info.tournament'), $match->tournament?->display_name ?: $match->format],
                        [__('site.match_info.date'), $match->match_date->translatedFormat('F j, Y')],
                        [__('site.live_score.time'), $match->match_date->translatedFormat('g:i A')],
                        [__('site.match_info.venue'), $match->venue ?: __('site.match_info.venue_not_set')],
                        [__('site.match_info.status'), $infoStatus],
                        [__('site.match_info.toss'), $tossInfo],
                    ];
                    $infoTeams = [
                        ['key' => 'rcb', 'name' => $rcbTeamName, 'logo' => $match->rcb_logo_url],
                        ['key' => 'opponent', 'name' => $match->display_opponent_name, 'logo' => $match->opponent_logo_url],
                    ];
                @endphp

                <div class="sb-info-page">
                    <section class="sb-info-overview">
                        <div class="sb-info-title">
                            <span class="sb-info-title-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" focusable="false">
                                    <circle cx="12" cy="12" r="9"></circle>
                                    <path d="M12 11v5m0-8h.01"></path>
                                </svg>
                            </span>
                            <div>
                                <h2>{{ __('site.live_score.match_information') }}</h2>
                                <p>{{ $matchFull }}</p>
                            </div>
                        </div>
                        <div class="sb-info-facts">
                            @foreach ($infoFacts as [$label, $value])
                                @if (filled($value))
                                    <div class="sb-info-fact">
                                        <span>{{ $label }}</span>
                                        <span class="sb-info-colon" aria-hidden="true">:</span>
                                        <strong>{{ $value }}</strong>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </section>

                    @if (filled($match->match_info))
                        <section class="sb-info-description">
                            <h3><i class="fas fa-circle-info" aria-hidden="true"></i> {{ __('site.live_score.match_information') }}</h3>
                            <div class="sb-match-info-text">{!! \App\Support\MatchInfoSanitizer::sanitize($match->match_info) !!}</div>
                        </section>
                    @endif

                    @if (!empty($infoSquads['rcb']) || !empty($infoSquads['opponent']))
                        <div class="sb-info-squads">
                            @foreach ($infoTeams as $team)
                                @php
                                    $teamSquad = $infoSquads[$team['key']] ?? ['playing' => [], 'extra' => []];
                                @endphp
                                @if ($teamSquad['playing'] || $teamSquad['extra'])
                                    <section class="sb-info-squad">
                                        <header class="sb-info-squad-head">
                                            @if ($team['logo'])
                                                <img src="{{ $team['logo'] }}" alt="{{ $team['name'] }}" loading="lazy">
                                            @else
                                                <span class="sb-info-logo-fallback">{{ mb_strtoupper(mb_substr($team['name'], 0, 2)) }}</span>
                                            @endif
                                            <div>
                                                <h3>{{ $team['name'] }}</h3>
                                                <span>{{ __('site.live_score.playing_xi') }}</span>
                                            </div>
                                        </header>
                                        @if ($teamSquad['playing'])
                                            <ol class="sb-info-player-list">
                                                @foreach ($teamSquad['playing'] as $player)
                                                    <li>
                                                        <span class="sb-info-player-number">{{ sprintf('%02d', $loop->iteration) }}</span>
                                                        <img src="{{ $player['photo'] }}" alt="" loading="lazy">
                                                        <span class="sb-info-player-name">{{ $player['name'] }}@if ($player['role'])<small>{{ $player['role'] }}</small>@endif</span>
                                                    </li>
                                                @endforeach
                                            </ol>
                                        @else
                                            <p class="sb-info-empty">{{ __('site.live_score.no_squad') }}</p>
                                        @endif

                                        @if ($teamSquad['extra'])
                                            <div class="sb-info-reserves-title">{{ __('site.live_score.reserves') }}</div>
                                            <div class="sb-info-reserves">
                                                @foreach ($teamSquad['extra'] as $player)
                                                    <div class="sb-info-reserve">
                                                        <span>{{ $player['position'] }}th Man</span>
                                                        <strong>{{ $player['name'] }}</strong>
                                                        @if ($player['role'])<small>{{ $player['role'] }}</small>@endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </section>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
            @endif

            @if ($tabDefs[5][3])
            <div class="sb-tab-content{{ $activeTab === 'commentary' ? ' active' : '' }}" id="sb-tab-commentary">
                @php
                    $oversRows = !empty($liveOvers) ? $liveOvers : $scorecard['commentary'];
                    $cmRcb = array_values(array_filter($oversRows, fn ($c) => $c['side'] === 'rcb'));
                    $cmOpp = array_values(array_filter($oversRows, fn ($c) => $c['side'] === 'opponent'));
                @endphp
                @if ($cmRcb && $cmOpp)
                    <div class="score-subtabs">
                        <div class="subtab-pair">
                            <button class="overs-subtab-btn active" data-over="rcb">{{ $rcbTeamName }}</button>
                            <button class="overs-subtab-btn" data-over="opp">{{ $match->display_opponent_name }}</button>
                        </div>
                    </div>
                @endif

                @if ($cmRcb)
                    <div class="overs-content active" id="overs-rcb">
                        <div class="table-scroll">
                            <table class="bowl-table">
                                <thead>
                                    <tr>
                                        <th>{{ __('site.live_score.over') }}</th>
                                        <th>{{ __('site.admin.score_at') }}</th>
                                        <th>{{ __('site.admin.ball_per_run') }}</th>
                                        <th>{{ __('site.admin.description') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($cmRcb as $cm)
                                        <tr>
                                            <td>{{ $cm['over'] }}</td>
                                            <td>{{ $cm['score'] }}</td>
                                            <td class="overs-runs-cell">{!! $sbBallChips($cm['runs']) !!}</td>
                                            <td>{{ $cm['description'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                @if ($cmOpp)
                    <div class="overs-content{{ $cmRcb ? '' : ' active' }}" id="overs-opp">
                        <div class="table-scroll">
                            <table class="bowl-table">
                                <thead>
                                    <tr>
                                        <th>{{ __('site.live_score.over') }}</th>
                                        <th>{{ __('site.admin.score_at') }}</th>
                                        <th>{{ __('site.admin.ball_per_run') }}</th>
                                        <th>{{ __('site.admin.description') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($cmOpp as $cm)
                                        <tr>
                                            <td>{{ $cm['over'] }}</td>
                                            <td>{{ $cm['score'] }}</td>
                                            <td class="overs-runs-cell">{!! $sbBallChips($cm['runs']) !!}</td>
                                            <td>{{ $cm['description'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>
            @endif
        </div>

        <p style="margin-top: 2rem; text-align: center;">
            <a href="{{ route('fixtures.index') }}" class="btn btn-outline">{{ __('site.back_to_matches') }}</a>
        </p>
    </div>
@endsection

@push('scripts')
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var tabButtons = Array.prototype.slice.call(document.querySelectorAll('.sb-tab-btn[data-tab]'));
        var liveScore = document.getElementById('scoreboardLiveScore');

        function activateTab(tabName) {
            var button = tabButtons.find(function (item) {
                return item.getAttribute('data-tab') === tabName;
            });
            var target = document.getElementById('sb-tab-' + tabName);
            if (!button || !target) return;

            tabButtons.forEach(function (item) {
                var active = item === button;
                item.classList.toggle('active', active);
                item.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            document.querySelectorAll('.sb-tab-content').forEach(function (panel) {
                panel.classList.toggle('active', panel === target);
            });
            var matchCard = document.getElementById('sbMatchCard');
            if (matchCard) matchCard.classList.toggle('sb-card-live-hidden', tabName === 'live');
        }

        tabButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                activateTab(btn.getAttribute('data-tab'));
            });
        });

        if (liveScore) {
            liveScore.addEventListener('scoreboard:status', function (event) {
                if (event.detail?.status === 'completed') activateTab('summary');
            });
            if (liveScore.dataset.status === 'completed') activateTab('summary');
        }

        function bindSubtabs(buttonSelector, dataAttr, panelClass, idPrefix) {
            var buttons = Array.prototype.slice.call(document.querySelectorAll(buttonSelector));
            var panels = Array.prototype.slice.call(document.querySelectorAll(panelClass));

            buttons.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var key = btn.getAttribute(dataAttr);

                    buttons.forEach(function (b) {
                        b.classList.toggle('active', b === btn);
                    });

                    panels.forEach(function (panel) {
                        panel.classList.toggle('active', panel.id === idPrefix + key);
                    });
                });
            });
        }

        bindSubtabs('.score-subtab-btn[data-innings]', 'data-innings', '.scorecard-innings', 'innings-');
        bindSubtabs('.squad-subtab-btn[data-squad]', 'data-squad', '.squad-content', 'squad-');
        bindSubtabs('.overs-subtab-btn[data-over]', 'data-over', '.overs-content', 'overs-');
    });
    </script>
@endpush
