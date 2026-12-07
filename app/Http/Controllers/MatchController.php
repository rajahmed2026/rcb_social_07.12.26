<?php

namespace App\Http\Controllers;

use App\Models\CricketMatch;
use App\Models\LiveScoreDelivery;
use App\Models\MatchPlayerStat;
use App\Models\Player;
use App\Models\Team;
use App\Services\LiveScoringService;
use Illuminate\Http\Request;

class MatchController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'all');

        $query = CricketMatch::query()->with(['opponentTeam', 'liveScoreSession', 'tossWinner']);

        if ($status === 'completed') {
            $query->completed();
        } elseif ($status === 'upcoming') {
            $query->upcoming();
        } elseif ($status === 'live') {
            $query->where('status', 'live')->orderByDesc('match_number')->orderByDesc('match_date');
        } else {
            $query->orderByDesc('match_number')->orderByDesc('match_date');
        }

        return view('frontend.fixtures', [
            'status' => $status,
            'hasLiveMatches' => CricketMatch::query()->where('status', 'live')->exists(),
            'matches' => $query->paginate(9)->withQueryString(),
        ]);
    }

    public function show(string $match, LiveScoringService $service)
    {
        $match = $this->resolveMatch($match);
        $match->loadMissing(['opponentTeam', 'liveScoreSession', 'tossWinner', 'tournament', 'playerOfMatch']);
        $liveState = $match->liveScoreSession && $match->liveScoreSession->status !== 'setup'
            ? $service->snapshot($match)
            : ['available' => false];
        $scorecard = $this->buildScorecard($match);

        if ($match->status === 'completed' && ($liveState['available'] ?? false)) {
            $scorecard = $this->addLiveInningsToScorecard($scorecard, $liveState, $match);
        }

        return view('frontend.scoreboard.show', [
            'match' => $match,
            'scorecard' => $scorecard,
            'liveState' => $liveState,
        ]);
    }

    public function live(string $match, LiveScoringService $service)
    {
        $match = $this->resolveMatch($match);
        $match->loadMissing('opponentTeam');
        $liveState = $service->snapshot($match);
        abort_unless($liveState['available'] && $liveState['status'] !== 'setup', 404);

        return view('frontend.live-score.show', [
            'match' => $match,
            'liveState' => $liveState,
            'rcbTeam' => Team::query()->where('is_rcb', true)->first(),
        ]);
    }

    public function liveData(string $match, LiveScoringService $service)
    {
        $match = $this->resolveMatch($match);
        $snapshot = $service->snapshot($match);
        abort_unless($snapshot['available'] && $snapshot['status'] !== 'setup', 404);

        return response()->json($snapshot);
    }

    private function resolveMatch(string $match): CricketMatch
    {
        [$number, $slug] = array_pad(explode('-', $match, 2), 2, '');
        $number = (int) $number;
        $matchByNumber = CricketMatch::where('match_number', $number)->first();
        $matchById = CricketMatch::find($number);

        if ($slug === '') {
            $match = $matchById ?? $matchByNumber;
        } elseif ($matchByNumber && $slug === \Illuminate\Support\Str::slug($matchByNumber->full_match_name, '-')) {
            $match = $matchByNumber;
        } elseif ($matchById && $slug === \Illuminate\Support\Str::slug($matchById->full_match_name, '-')) {
            $match = $matchById;
        } else {
            $match = $matchByNumber ?? $matchById;
        }

        abort_if(!$match, 404);

        return $match;
    }

    private function parseScore(?string $score): array
    {
        if (!$score || $score === '-') {
            return [0, 0];
        }

        $parts = explode('-', $score, 2);

        return [(int) $parts[0], (int) ($parts[1] ?? 0)];
    }

    private function buildScorecard(CricketMatch $match): array
    {
        $rcbTeam = Team::where('is_rcb', 1)->first();
        $squadPlayers = $match->squad()->orderByPivot('position')->orderBy('players.id')->get();
        $stored = $match->stats()->get();

        $bowlerFielderIds = $stored->pluck('bowler_id')
            ->merge($stored->pluck('fielder_id'))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $playerNames = $bowlerFielderIds
            ? Player::whereIn('id', $bowlerFielderIds)->pluck('name', 'id')->all()
            : [];

        $rcbPlayers = $squadPlayers->filter(fn ($p) => $rcbTeam && (int) $p->team_id === (int) $rcbTeam->id)->values();
        $oppPlayers = $squadPlayers->filter(fn ($p) => !$rcbTeam || (int) $p->team_id !== (int) $rcbTeam->id)->values();

        $innings = [];
        foreach (['rcb', 'opponent'] as $side) {
            $sideBat = $stored->where('side', $side)->where('stat_type', 'batting')->values();
            $sideBowl = $stored->where('side', $side)->where('stat_type', 'bowling')->values();

            if ($sideBat->isEmpty() && $sideBowl->isEmpty()) {
                $innings[$side] = null;
                continue;
            }

            $innings[$side] = $this->inningsFromStats(
                $sideBat,
                $sideBowl,
                $side === 'rcb' ? $match->rcb_score : $match->opponent_score,
                $side === 'rcb' ? $match->rcb_overs : $match->opponent_overs,
                $side === 'rcb' ? $match->rcb_extras : $match->opponent_extras,
                $match->matchExtras->firstWhere('side', $side),
                $match->fow->where('side', $side)->sortBy('sort_order')->values(),
                $side === 'rcb' ? $rcbPlayers : $oppPlayers,
                $playerNames
            );
        }

        $squads = [
            'rcb' => $this->buildSquad($rcbPlayers),
            'opponent' => $this->buildSquad($oppPlayers),
        ];
        $infoSquads = [];
        foreach (['rcb' => $rcbPlayers, 'opponent' => $oppPlayers] as $side => $players) {
            $infoSquads[$side] = [
                'playing' => $players
                    ->filter(fn ($player) => ($player->pivot->squad_type ?? 'playing') === 'playing')
                    ->map(fn ($player) => [
                        'name' => $player->display_name,
                        'role' => $player->display_role,
                        'photo' => $player->photo_url,
                    ])->values()->all(),
                'extra' => $players
                    ->filter(fn ($player) => ($player->pivot->squad_type ?? 'playing') === 'extra')
                    ->map(fn ($player) => [
                        'name' => $player->display_name,
                        'role' => $player->display_role,
                        'photo' => $player->photo_url,
                        'position' => (int) ($player->pivot->position ?? 12),
                    ])->values()->all(),
            ];
        }

        return [
            'rcb' => $innings['rcb'],
            'opponent' => $innings['opponent'],
            'squads' => $squads,
            'info_squads' => $infoSquads,
            'commentary' => $match->commentary->sortBy('sort_order')->values()->map(fn ($c) => [
                'side' => $c->side === 'opponent' ? 'opponent' : 'rcb',
                'over' => (string) $c->over_number,
                'score' => (string) $c->score_at,
                'ball' => (string) $c->ball_number,
                'runs' => (string) $c->ball_per_run,
                'description' => (string) $c->description,
            ])->all(),
            'flags' => [
                'info' => trim((string) $match->match_info) !== '',
                'result' => $match->winner_team_id !== null
                    || filled($match->result_text)
                    || (filled($match->rcb_score) && filled($match->opponent_score)),
                'scorecard' => $stored->isNotEmpty(),
                'squad' => $squadPlayers->isNotEmpty(),
                'commentary' => $match->commentary()->exists(),
            ],
        ];
    }

    private function addLiveInningsToScorecard(array $scorecard, array $liveState, CricketMatch $match): array
    {
        $players = collect($liveState['players'] ?? [])->keyBy('id');
        foreach (['rcb', 'opponent'] as $side) {
            foreach ($scorecard['squads'][$side] ?? [] as $player) {
                $current = $players->get($player['id']) ?? [];
                $players->put($player['id'], array_merge($player, $current));
            }
        }

        $deliveriesByInnings = LiveScoreDelivery::query()
            ->where('match_id', $match->id)
            ->orderBy('innings_number')
            ->orderBy('sequence')
            ->get()
            ->groupBy('innings_number');

        foreach ([1, 2] as $number) {
            $side = $liveState['innings_sides'][$number] ?? null;
            $summary = $liveState['innings'][$number] ?? null;

            if (! in_array($side, ['rcb', 'opponent'], true) || $scorecard[$side] !== null || ! $summary) {
                continue;
            }

            if (empty($summary['batters']) && empty($summary['bowlers'])) {
                continue;
            }

            $inningsDeliveries = $deliveriesByInnings->get($number, collect());
            $wickets = $inningsDeliveries
                ->filter(fn (LiveScoreDelivery $delivery) => $delivery->is_wicket)
                ->keyBy('dismissed_player_id');
            $batters = collect($summary['batters'])->keyBy('id');
            $participantIds = $inningsDeliveries
                ->flatMap(fn (LiveScoreDelivery $delivery) => [$delivery->striker_id, $delivery->non_striker_id])
                ->filter()
                ->unique()
                ->values();

            $batting = $participantIds->map(function ($playerId) use ($batters, $players, $wickets) {
                $batter = $batters->get($playerId, []);
                $player = $players->get($playerId, []);
                $wicket = $wickets->get($playerId);
                $runs = (int) ($batter['runs'] ?? 0);
                $balls = (int) ($batter['balls'] ?? 0);
                $isOut = (bool) ($batter['out'] ?? false) || $wicket !== null;

                return [
                    'id' => $playerId,
                    'name' => $player['name'] ?? 'Unknown player',
                    'photo' => $player['photo'] ?? null,
                    'runs' => $runs,
                    'balls' => $balls,
                    'fours' => (int) ($batter['fours'] ?? 0),
                    'sixes' => (int) ($batter['sixes'] ?? 0),
                    'sr' => $balls > 0 ? number_format($runs * 100 / $balls, 2) : '0.00',
                    'dismissal' => $isOut && $wicket
                        ? $this->formatLiveDismissal($wicket, $players)
                        : ($isOut ? 'out' : 'not out'),
                ];
            })->values()->all();

            $bowling = collect($summary['bowlers'])->map(function (array $bowler) use ($players) {
                $legalBalls = (int) $bowler['legal_balls'];
                $player = $players->get($bowler['id'], []);

                return [
                    'id' => $bowler['id'],
                    'name' => $player['name'] ?? 'Unknown player',
                    'overs' => intdiv($legalBalls, 6) . '.' . ($legalBalls % 6),
                    'maidens' => (int) $bowler['maidens'],
                    'runs' => (int) $bowler['runs'],
                    'wickets' => (int) $bowler['wickets'],
                    'wides' => (int) $bowler['wides'],
                    'noballs' => (int) $bowler['no_balls'],
                    'econ' => $legalBalls > 0 ? number_format($bowler['runs'] * 6 / $legalBalls, 2) : '0.00',
                ];
            })->values()->all();

            $extras = $summary['extras'] ?? [];
            $battedIds = $participantIds->map(fn ($id) => (int) $id);
            $didNotBat = collect($scorecard['squads'][$side] ?? [])
                ->reject(fn (array $player) => $battedIds->contains((int) $player['id']))
                ->map(fn (array $player) => ['id' => $player['id'], 'name' => $player['name']])
                ->values()
                ->all();
            $scorecard[$side] = [
                'batting' => $batting,
                'did_not_bat' => $didNotBat,
                'bowling' => $bowling,
                'fow' => collect($summary['fall_of_wickets'] ?? [])->map(function (array $wicket) use ($players) {
                    $player = $players->get($wicket['player_id'], []);

                    return [
                        'id' => $wicket['player_id'],
                        'name' => $player['name'] ?? 'Unknown player',
                        'score' => $wicket['runs'] . '-' . $wicket['wicket'],
                        'over' => $wicket['over'],
                    ];
                })->values()->all(),
                'extras' => (int) ($extras['total'] ?? 0),
                'extras_breakdown' => [
                    'byes' => (int) ($extras['bye'] ?? 0),
                    'leg_byes' => (int) ($extras['leg_bye'] ?? 0),
                    'wides' => (int) ($extras['wide'] ?? 0),
                    'no_balls' => (int) ($extras['no_ball'] ?? 0),
                    'total' => (int) ($extras['total'] ?? 0),
                ],
                'total' => (int) $summary['runs'],
                'wickets' => (int) $summary['wickets'],
                'overs' => $summary['overs'],
            ];
        }

        return $scorecard;
    }

    private function formatLiveDismissal(LiveScoreDelivery $delivery, $players): string
    {
        $bowler = $players->get($delivery->bowler_id, [])['name'] ?? null;
        $fielder = $players->get($delivery->fielder_id, [])['name'] ?? null;

        return match ($delivery->dismissal_type) {
            'bowled' => $bowler ? "b {$bowler}" : 'bowled',
            'lbw' => $bowler ? "lbw b {$bowler}" : 'lbw',
            'caught' => $fielder && $bowler
                ? ((int) $delivery->fielder_id === (int) $delivery->bowler_id ? "c & b {$bowler}" : "c {$fielder} b {$bowler}")
                : ($fielder ? "c {$fielder}" : ($bowler ? "c b {$bowler}" : 'caught')),
            'caught_and_bowled' => $bowler ? "c & b {$bowler}" : 'caught and bowled',
            'stumped' => $fielder && $bowler
                ? "st {$fielder} b {$bowler}"
                : ($fielder ? "st {$fielder}" : 'stumped'),
            'run_out' => $fielder ? "run out ({$fielder})" : 'run out',
            'hit_wicket' => $bowler ? "hit wicket b {$bowler}" : 'hit wicket',
            default => 'out',
        };
    }

    private function inningsFromStats($batRows, $bowlRows, ?string $score, ?string $overs, ?int $extrasColumn, $extrasRow, $fowRows, $squadPlayers = null, array $playerNames = []): array
    {
        [$teamRuns, $teamWickets] = $this->parseScore($score);

        $batting = [];
        $didNotBat = [];

        foreach ($batRows as $row) {
            $name = $row->player?->name ?: $row->name;
            $runs = (int) $row->runs;
            $balls = (int) $row->balls;
            $dismissal = trim((string) $row->dismissal) ?: 'not out';

            if (mb_strtolower($dismissal) === 'did not bat') {
                $didNotBat[$row->player_id ? 'p:' . $row->player_id : 'n:' . $name] = [
                    'id' => $row->player_id,
                    'name' => $name,
                ];

                continue;
            }

            $batting[] = [
                'id' => $row->player_id,
                'name' => $name,
                'photo' => $row->player?->photo_url,
                'runs' => $runs,
                'balls' => $balls,
                'fours' => (int) $row->fours,
                'sixes' => (int) $row->sixes,
                'sr' => $balls > 0 ? number_format($runs * 100 / $balls, 2) : '0.00',
                'dismissal' => $this->formatDismissal($dismissal, $row, $playerNames),
            ];
        }

        $battedIds = array_map('intval', array_filter(array_column($batting, 'id')));

        foreach ($squadPlayers ?? collect() as $player) {
            $id = (int) $player->id;

            if (in_array($id, $battedIds, true) || isset($didNotBat['p:' . $id])) {
                continue;
            }

            $didNotBat['p:' . $id] = [
                'id' => $player->id,
                'name' => $player->name,
            ];
        }

        $bowling = $bowlRows->map(function ($row) {
            $oversFloat = $this->parseOversText($row->overs);

            return [
                'id' => $row->player_id,
                'name' => $row->player?->name ?: $row->name,
                'overs' => $row->overs,
                'maidens' => (int) $row->maidens,
                'runs' => (int) $row->runs,
                'wickets' => (int) $row->wickets,
                'wides' => (int) $row->wides,
                'noballs' => (int) $row->noballs,
                'econ' => $oversFloat > 0 ? number_format($row->runs / $oversFloat, 2) : '0.00',
            ];
        })->values()->all();

        $extras = [
            'byes' => (int) ($extrasRow?->byes ?? 0),
            'leg_byes' => (int) ($extrasRow?->leg_byes ?? 0),
            'wides' => (int) ($extrasRow?->wides ?? 0),
            'no_balls' => (int) ($extrasRow?->no_balls ?? 0),
            'total' => 0,
        ];

        $extras['total'] = (int) ($extrasRow?->total ?? 0) > 0
            ? (int) $extrasRow->total
            : $extras['byes'] + $extras['leg_byes'] + $extras['wides'] + $extras['no_balls'];

        if ($extras['total'] <= 0) {
            $extras['total'] = (int) ($extrasColumn ?? 0);
        }

        $fow = $fowRows->map(function ($f) {
            $name = $f->player?->name ?: (string) $f->name;
            $scoreTxt = trim(trim((string) $f->score) . '-' . trim((string) $f->wicket_no), '-');

            return [
                'id' => $f->player_id,
                'name' => $name,
                'score' => $scoreTxt !== '' ? $scoreTxt : '-',
                'over' => (string) ($f->over ?? ''),
            ];
        })->values()->all();

        return [
            'batting' => $batting,
            'did_not_bat' => array_values($didNotBat),
            'bowling' => $bowling,
            'fow' => $fow,
            'extras' => $extras['total'],
            'extras_breakdown' => $extras,
            'total' => $teamRuns,
            'wickets' => $teamWickets,
            'overs' => $overs,
        ];
    }

    private function formatDismissal(string $dismissal, $row, array $playerNames): string
    {
        $type = mb_strtolower(trim($dismissal));
        $bowler = $playerNames[$row->bowler_id] ?? null;
        $fielder = $playerNames[$row->fielder_id] ?? null;

        switch ($type) {
            case 'caught':
                if ($fielder && $bowler && (int) $row->fielder_id === (int) $row->bowler_id) {
                    return "c & b {$bowler}";
                }

                if ($fielder && $bowler) {
                    return "c {$fielder} b {$bowler}";
                }

                return $fielder ? "c {$fielder}" : ($bowler ? "c b {$bowler}" : 'caught');
            case 'bowled':
                return $bowler ? "b {$bowler}" : 'bowled';
            case 'lbw':
                return $bowler ? "lbw b {$bowler}" : 'lbw';
            case 'stumped':
                if ($fielder && $bowler) {
                    return "st {$fielder} b {$bowler}";
                }

                return $fielder ? "st {$fielder}" : 'stumped';
            case 'run out':
                return $fielder ? "run out ({$fielder})" : 'run out';
            case 'not out':
            case '':
                return 'not out';
            default:
                return ucfirst($type);
        }
    }

    private function parseOversText(?string $overs): float
    {
        if (!$overs || $overs === '-') {
            return 0.0;
        }

        $parts = explode('.', $overs, 2);

        return (float) $parts[0] + ((int) ($parts[1] ?? 0)) / 6;
    }

    private function buildSquad($players): array
    {
        $ids = $players->pluck('id')->filter()->map(fn ($id) => (int) $id)->values()->all();

        $batAgg = collect();
        $bowlAgg = collect();

        if ($ids) {
            $batAgg = MatchPlayerStat::query()
                ->whereIn('player_id', $ids)
                ->where('stat_type', 'batting')
                ->whereRaw("LOWER(TRIM(COALESCE(dismissal, ''))) <> 'did not bat'")
                ->selectRaw('player_id, COUNT(*) AS innings_count, COALESCE(SUM(runs), 0) AS runs_total, COALESCE(SUM(balls), 0) AS balls_total, COALESCE(MAX(runs), 0) AS highest, SUM(CASE WHEN runs >= 100 THEN 1 ELSE 0 END) AS hundreds, SUM(CASE WHEN runs >= 50 AND runs < 100 THEN 1 ELSE 0 END) AS fifties')
                ->groupBy('player_id')
                ->get()
                ->keyBy('player_id');

            $bowlAgg = MatchPlayerStat::query()
                ->whereIn('player_id', $ids)
                ->where('stat_type', 'bowling')
                ->selectRaw("player_id, COALESCE(SUM(runs), 0) AS runs_conceded, COALESCE(SUM(CASE WHEN overs IS NULL OR overs = '' THEN 0 ELSE FLOOR(CAST(overs AS DECIMAL(6,2))) * 6 + ROUND((CAST(overs AS DECIMAL(6,2)) - FLOOR(CAST(overs AS DECIMAL(6,2)))) * 10) END), 0) AS balls_bowled")
                ->groupBy('player_id')
                ->get()
                ->keyBy('player_id');
        }

        return $players->map(function ($p) use ($batAgg, $bowlAgg) {
            $bat = $batAgg->get($p->id);
            $bowl = $bowlAgg->get($p->id);

            $balls = (int) ($bat->balls_total ?? 0);
            $batRuns = (int) ($bat->runs_total ?? 0);
            $ballsBowled = (int) ($bowl->balls_bowled ?? 0);
            $runsConceded = (int) ($bowl->runs_conceded ?? 0);

            return [
                'id' => $p->id,
                'name' => $p->display_name,
                'photo' => $p->photo_url,
                'squad_type' => $p->pivot->squad_type ?? 'playing',
                'position' => (int) ($p->pivot->position ?? 0),
                'matches' => (int) $p->matches_played,
                'innings' => (int) ($bat->innings_count ?? 0),
                'runs' => (int) $p->runs,
                'avg' => $p->matches_played > 0 ? round($p->runs / $p->matches_played, 2) : '-',
                'hs' => $bat ? (int) $bat->highest : '-',
                'bat_sr' => $balls > 0 ? number_format($batRuns * 100 / $balls, 2) : '-',
                'fifties' => $bat ? (int) $bat->fifties : '-',
                'hundreds' => $bat ? (int) $bat->hundreds : '-',
                'wickets' => (int) $p->wickets,
                'economy' => $ballsBowled > 0 ? number_format($runsConceded / ($ballsBowled / 6), 2) : '-',
            ];
        })->all();
    }
}
