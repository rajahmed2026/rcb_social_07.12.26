<?php

namespace App\Services;

use App\Models\CricketMatch;
use App\Models\LiveScoreDelivery;
use App\Models\LiveScoreSession;
use App\Models\Player;
use App\Models\Team;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LiveScoringService
{
    public function playersForSide(CricketMatch $match, string $side): EloquentCollection
    {
        $team = $this->teamForSide($match, $side);
        $rcbTeamId = Team::query()->where('is_rcb', true)->value('id');

        $squad = $match->squad()
            ->wherePivot('squad_type', 'playing')
            ->when($team, fn ($query) => $query->where('players.team_id', $team->id))
            ->when(! $team && $side === 'opponent' && $rcbTeamId, fn ($query) => $query->where('players.team_id', '!=', $rcbTeamId))
            ->orderByPivot('position')
            ->get();

        if ($squad->isNotEmpty()) {
            return $squad;
        }

        if (! $team) {
            return new EloquentCollection();
        }

        return Player::query()
            ->where('team_id', $team->id)
            ->where('status', true)
            ->orderBy('name')
            ->get();
    }

    public function snapshot(CricketMatch $match): array
    {
        $session = LiveScoreSession::query()->where('match_id', $match->id)->first();

        if (! $session) {
            return ['available' => false];
        }

        $deliveries = LiveScoreDelivery::query()
            ->where('match_id', $match->id)
            ->orderBy('innings_number')
            ->orderBy('sequence')
            ->get();

        $innings = [];
        foreach ([1, 2] as $number) {
            $innings[$number] = $this->summarize(
                $deliveries->where('innings_number', $number)->values()
            );
        }

        $ids = collect([
            $session->striker_id,
            $session->non_striker_id,
            $session->bowler_id,
            $session->toss_winner_id,
        ])->merge($deliveries->flatMap(fn ($delivery) => [
            $delivery->striker_id,
            $delivery->non_striker_id,
            $delivery->bowler_id,
            $delivery->dismissed_player_id,
            $delivery->fielder_id,
        ]))->filter()->unique()->values();

        $players = $ids->isEmpty()
            ? collect()
            : Player::query()->whereIn('id', $ids)->get(['id', 'name', 'photo'])->keyBy('id');
        $playerNames = $players->mapWithKeys(fn (Player $player) => [$player->id => $player->display_name]);

        return [
            'available' => true,
            'status' => $session->status,
            'completion_reason' => $session->completion_reason,
            'result_text' => $match->result_text,
            'winner_side' => $match->status === 'completed'
                ? ($match->won === null ? 'tie' : ($match->won ? 'rcb' : 'opponent'))
                : null,
            'player_of_match_id' => $match->player_of_match_id,
            'innings_number' => $session->innings_number,
            'max_overs' => $session->max_overs,
            'batting_side' => $session->batting_side,
            'first_innings_side' => $session->first_innings_side,
            'target' => $session->target,
            'note' => $session->note,
            'version' => $session->version,
            'toss' => [
                'winner_id' => $session->toss_winner_id,
                'decision' => $session->toss_decision,
            ],
            'innings_sides' => [
                1 => $session->first_innings_side,
                2 => $session->innings_number >= 2 && $session->first_innings_side
                    ? $this->oppositeSide($session->first_innings_side)
                    : null,
            ],
            'current' => [
                'striker_id' => $session->striker_id,
                'non_striker_id' => $session->non_striker_id,
                'bowler_id' => $session->bowler_id,
            ],
            'innings' => $innings,
            'current_innings' => $innings[$session->innings_number] ?? $innings[1],
            'overs' => $this->overSummaries($deliveries, $session, $playerNames),
            'players' => $players->map(fn (Player $player) => [
                'id' => $player->id,
                'name' => $player->display_name,
                'photo' => $player->photo_url,
            ])->all(),
        ];
    }

    public function start(CricketMatch $match, array $data): LiveScoreSession
    {
        return DB::transaction(function () use ($match, $data) {
            $session = LiveScoreSession::query()
                ->where('match_id', $match->id)
                ->lockForUpdate()
                ->first();

            if ($session && $session->status !== 'setup') {
                throw ValidationException::withMessages([
                    'match' => 'Live scoring has already started for this match.',
                ]);
            }

            if (! $session && in_array($match->status, ['completed', 'abandoned', 'cancelled'], true)) {
                throw ValidationException::withMessages([
                    'match' => 'Live scoring cannot be started for a finished or cancelled match.',
                ]);
            }

            $side = $data['batting_side'];
            $strikerId = $data['striker_id'] ?? null;
            $nonStrikerId = $data['non_striker_id'] ?? null;
            $bowlerId = $data['bowler_id'] ?? null;

            if ($strikerId) {
                $this->assertPlayerForSide($match, $side, (int) $strikerId);
            }
            if ($nonStrikerId) {
                $this->assertPlayerForSide($match, $side, (int) $nonStrikerId);
            }
            if ($bowlerId) {
                $this->assertPlayerForSide($match, $this->oppositeSide($side), (int) $bowlerId);
            }

            if ($strikerId && $nonStrikerId && (int) $strikerId === (int) $nonStrikerId) {
                throw ValidationException::withMessages([
                    'non_striker_id' => 'Select two different batters.',
                ]);
            }

            $tossTeam = isset($data['toss_winner_side'])
                ? $this->teamForSide($match, $data['toss_winner_side'])
                : null;

            $session = LiveScoreSession::updateOrCreate(
                ['match_id' => $match->id],
                [
                    'status' => 'live',
                    'innings_number' => 1,
                    'max_overs' => $data['max_overs'],
                    'batting_side' => $side,
                    'first_innings_side' => $side,
                    'target' => null,
                    'striker_id' => $strikerId,
                    'non_striker_id' => $nonStrikerId,
                    'bowler_id' => $bowlerId,
                    'toss_winner_id' => $tossTeam?->id,
                    'toss_decision' => $data['toss_decision'] ?? null,
                    'started_at' => now(),
                    'completed_at' => null,
                    'version' => ($session?->version ?? 0) + 1,
                ]
            );

            $match->update([
                'status' => 'live',
                'toss_winner_id' => $tossTeam?->id,
                'toss_elected' => $data['toss_decision'] ?? null,
            ]);

            return $session->refresh();
        });
    }

    public function updateCrease(CricketMatch $match, array $data): LiveScoreSession
    {
        return DB::transaction(function () use ($match, $data) {
            $session = $this->lockedSession($match);
            if ($session->status !== 'live') {
                throw ValidationException::withMessages(['match' => 'Player selection can only be changed during a live innings.']);
            }

            $side = $session->batting_side;

            foreach (['striker_id', 'non_striker_id'] as $key) {
                if (! empty($data[$key])) {
                    $this->assertPlayerForSide($match, $side, (int) $data[$key]);
                }
            }

            if (! empty($data['bowler_id'])) {
                $this->assertBowlerAvailable($match, $session, (int) $data['bowler_id']);
            }

            $strikerId = $data['striker_id'] ?? null;
            $nonStrikerId = $data['non_striker_id'] ?? null;
            if ($strikerId && $nonStrikerId && (int) $strikerId === (int) $nonStrikerId) {
                throw ValidationException::withMessages([
                    'non_striker_id' => 'Select two different batters.',
                ]);
            }

            $session->update([
                'striker_id' => $strikerId,
                'non_striker_id' => $nonStrikerId,
                'bowler_id' => $data['bowler_id'] ?? null,
                'version' => $session->version + 1,
            ]);

            return $session->refresh();
        });
    }

    public function updateToss(CricketMatch $match, array $data): LiveScoreSession
    {
        return DB::transaction(function () use ($match, $data) {
            $session = $this->lockedSession($match);
            $tossWinnerSide = $data['toss_winner_side'] ?? null;
            $tossTeam = $tossWinnerSide ? $this->teamForSide($match, $tossWinnerSide) : null;
            $decision = $tossTeam ? ($data['toss_decision'] ?? null) : null;

            $session->update([
                'toss_winner_id' => $tossTeam?->id,
                'toss_decision' => $decision,
                'version' => $session->version + 1,
            ]);
            $match->update([
                'toss_winner_id' => $tossTeam?->id,
                'toss_elected' => $decision,
            ]);

            return $session->refresh();
        });
    }

    public function recordDelivery(CricketMatch $match, array $data, int $userId): LiveScoreSession
    {
        return DB::transaction(function () use ($match, $data, $userId) {
            $session = $this->lockedSession($match);

            if ($session->status !== 'live') {
                throw ValidationException::withMessages(['match' => 'This innings is not live.']);
            }

            if (! empty($data['idempotency_token'])) {
                $existing = LiveScoreDelivery::query()
                    ->where('match_id', $match->id)
                    ->where('idempotency_token', $data['idempotency_token'])
                    ->exists();
                if ($existing) {
                    return $session;
                }
            }

            $this->assertPlayerForSide($match, $session->batting_side, (int) $session->striker_id);
            $this->assertPlayerForSide($match, $this->oppositeSide($session->batting_side), (int) $session->bowler_id);

            $summary = $this->summarize(
                LiveScoreDelivery::query()
                    ->where('match_id', $match->id)
                    ->where('innings_number', $session->innings_number)
                    ->orderBy('sequence')
                    ->get()
            );

            if ($summary['legal_balls'] >= $session->max_overs * 6 || $summary['wickets'] >= 10) {
                throw ValidationException::withMessages(['match' => 'This innings has already finished.']);
            }

            $extraType = $data['extra_type'] ?? null;
            $extraRuns = (int) ($data['extra_runs'] ?? 0);
            $batterRuns = (int) ($data['batter_runs'] ?? 0);
            if (in_array($extraType, ['wide', 'bye', 'leg_bye'], true) && $batterRuns > 0) {
                throw ValidationException::withMessages(['batter_runs' => 'These extras cannot also be counted as batter runs.']);
            }
            if (in_array($extraType, ['wide', 'no_ball'], true) && $extraRuns < 1) {
                throw ValidationException::withMessages(['extra_runs' => 'Wides and no-balls must add at least one extra run.']);
            }
            if (in_array($extraType, ['bye', 'leg_bye'], true) && $extraRuns < 1) {
                throw ValidationException::withMessages(['extra_runs' => 'Byes must add at least one extra run.']);
            }

            $dismissedId = $data['dismissed_player_id'] ?? $session->striker_id;
            $isWicket = ! empty($data['is_wicket']);
            if ($isWicket) {
                $this->assertPlayerForSide($match, $session->batting_side, (int) $dismissedId);
            }

            $fielderRequired = $isWicket
                && in_array($data['dismissal_type'] ?? null, ['caught', 'run_out', 'stumped'], true);
            if ($fielderRequired && empty($data['fielder_id'])) {
                throw ValidationException::withMessages([
                    'fielder_id' => __('site.live_score.choose_fielder'),
                ]);
            }

            $fielderId = $fielderRequired ? (int) $data['fielder_id'] : null;
            if ($fielderId) {
                $this->assertPlayerForSide($match, $this->oppositeSide($session->batting_side), $fielderId);
            }

            $sequence = (int) LiveScoreDelivery::query()
                ->where('match_id', $match->id)
                ->where('innings_number', $session->innings_number)
                ->max('sequence') + 1;

            LiveScoreDelivery::create([
                'match_id' => $match->id,
                'innings_number' => $session->innings_number,
                'sequence' => $sequence,
                'batting_side' => $session->batting_side,
                'striker_id' => $session->striker_id,
                'non_striker_id' => $session->non_striker_id,
                'bowler_id' => $session->bowler_id,
                'batter_runs' => $batterRuns,
                'extra_type' => $extraType,
                'extra_runs' => $extraRuns,
                'is_wicket' => $isWicket,
                'dismissal_type' => $data['dismissal_type'] ?? null,
                'dismissed_player_id' => $dismissedId,
                'fielder_id' => $fielderId,
                'legal_ball' => ! in_array($extraType, ['wide', 'no_ball'], true),
                'commentary' => $data['commentary'] ?? null,
                'idempotency_token' => $data['idempotency_token'] ?? null,
                'created_by' => $userId,
            ]);

            $legalBall = ! in_array($extraType, ['wide', 'no_ball'], true);
            $strikerId = $session->striker_id;
            $nonStrikerId = $session->non_striker_id;
            $nextStriker = $strikerId;
            $nextNonStriker = $nonStrikerId;

            $strikeChangingRuns = match ($extraType) {
                'wide' => max(0, $extraRuns - 1),
                'no_ball' => $batterRuns,
                'bye', 'leg_bye' => $extraRuns,
                default => $batterRuns,
            };
            if (($strikeChangingRuns % 2) === 1) {
                [$nextStriker, $nextNonStriker] = [$nonStrikerId, $strikerId];
            }

            if (! empty($data['is_wicket'])) {
                if ((int) $dismissedId === (int) $nextStriker) {
                    $nextStriker = null;
                } elseif ((int) $dismissedId === (int) $nextNonStriker) {
                    $nextNonStriker = null;
                }
            }

            $updated = $this->summarize(
                LiveScoreDelivery::query()
                    ->where('match_id', $match->id)
                    ->where('innings_number', $session->innings_number)
                    ->orderBy('sequence')
                    ->get()
            );

            if ($legalBall && $updated['legal_balls'] > 0 && $updated['legal_balls'] % 6 === 0) {
                if (! empty($data['is_wicket']) && $nextStriker === null) {
                    $nextStriker = $nextNonStriker;
                    $nextNonStriker = null;
                } elseif (! empty($data['is_wicket']) && $nextNonStriker === null) {
                    $nextNonStriker = $nextStriker;
                    $nextStriker = null;
                } else {
                    [$nextStriker, $nextNonStriker] = [$nextNonStriker, $nextStriker];
                }
                $session->bowler_id = null;
            }

            $session->striker_id = $nextStriker;
            $session->non_striker_id = $nextNonStriker;
            $session->version++;

            $inningsComplete = $updated['wickets'] >= 10
                || $updated['legal_balls'] >= $session->max_overs * 6;

            if ($session->innings_number === 2 && $session->target && $updated['runs'] >= $session->target) {
                $this->completeAutomatically($match, $session, $updated, true);
            } elseif ($inningsComplete && $session->innings_number === 1) {
                $session->status = 'innings_break';
            } elseif ($inningsComplete && $session->innings_number === 2) {
                $this->completeAutomatically($match, $session, $updated, false);
            }

            $session->save();
            $this->syncMatchScore($match, $session);

            return $session->refresh();
        });
    }

    public function undo(CricketMatch $match): LiveScoreSession
    {
        return DB::transaction(function () use ($match) {
            $session = $this->lockedSession($match);

            if (
                ! in_array($session->status, ['live', 'innings_break'], true)
                && ! ($session->status === 'completed' && $session->completion_reason === 'delivery')
            ) {
                throw ValidationException::withMessages(['match' => 'There is no live delivery to undo.']);
            }

            $last = LiveScoreDelivery::query()
                ->where('match_id', $match->id)
                ->where('innings_number', $session->innings_number)
                ->orderByDesc('sequence')
                ->lockForUpdate()
                ->first();

            if (! $last) {
                throw ValidationException::withMessages(['match' => 'There are no deliveries to undo in this innings.']);
            }

            $session->striker_id = $last->striker_id;
            $session->non_striker_id = $last->non_striker_id;
            $session->bowler_id = $last->bowler_id;
            $session->status = 'live';
            $session->completion_reason = null;
            $session->completed_at = null;
            $session->version++;
            $session->save();
            $last->delete();

            $match->update([
                'status' => 'live',
                'result_text' => null,
                'winner_team_id' => null,
                'player_of_match_id' => null,
                'won' => null,
            ]);
            $this->syncMatchScore($match, $session);

            return $session->refresh();
        });
    }

    public function startSecondInnings(CricketMatch $match, array $data): LiveScoreSession
    {
        return DB::transaction(function () use ($match, $data) {
            $session = $this->lockedSession($match);

            if ($session->status !== 'innings_break' || $session->innings_number !== 1) {
                throw ValidationException::withMessages(['match' => 'The first innings is not ready to close.']);
            }

            $side = $this->oppositeSide($session->first_innings_side);
            $this->assertPlayerForSide($match, $side, (int) $data['striker_id']);
            $this->assertPlayerForSide($match, $side, (int) $data['non_striker_id']);
            $this->assertPlayerForSide($match, $this->oppositeSide($side), (int) $data['bowler_id']);

            if ((int) $data['striker_id'] === (int) $data['non_striker_id']) {
                throw ValidationException::withMessages(['non_striker_id' => 'Select two different batters.']);
            }

            $firstInnings = $this->summarize(
                LiveScoreDelivery::query()
                    ->where('match_id', $match->id)
                    ->where('innings_number', 1)
                    ->get()
            );

            $session->update([
                'status' => 'live',
                'innings_number' => 2,
                'batting_side' => $side,
                'target' => $firstInnings['runs'] + 1,
                'striker_id' => $data['striker_id'],
                'non_striker_id' => $data['non_striker_id'],
                'bowler_id' => $data['bowler_id'],
                'version' => $session->version + 1,
            ]);

            return $session->refresh();
        });
    }

    public function updateNote(CricketMatch $match, ?string $note): LiveScoreSession
    {
        return DB::transaction(function () use ($match, $note) {
            $session = $this->lockedSession($match);
            $session->update(['note' => $note, 'version' => $session->version + 1]);

            return $session->refresh();
        });
    }

    public function finish(CricketMatch $match, array $data): LiveScoreSession
    {
        return DB::transaction(function () use ($match, $data) {
            $session = $this->lockedSession($match);
            $alreadyCompleted = $session->status === 'completed';

            if (! $alreadyCompleted && ! in_array($session->status, ['live', 'innings_break'], true)) {
                throw ValidationException::withMessages(['match' => 'This match cannot be completed right now.']);
            }

            if ($alreadyCompleted) {
                $winnerSide = $match->won === null ? 'tie' : ($match->won ? 'rcb' : 'opponent');
                $playerOfMatchId = isset($data['player_of_match_id']) ? (int) $data['player_of_match_id'] : null;
                if ($playerOfMatchId) {
                    $eligibleSides = $winnerSide === 'tie' ? ['rcb', 'opponent'] : [$winnerSide];
                    $eligible = collect($eligibleSides)->contains(
                        fn (string $side) => $this->playersForSide($match, $side)->contains('id', $playerOfMatchId)
                    );

                    if (! $eligible) {
                        throw ValidationException::withMessages([
                            'player_of_match_id' => __('site.live_score.player_of_match_winner_only'),
                        ]);
                    }
                }

                $match->update(['player_of_match_id' => $playerOfMatchId]);
                $session->update(['version' => $session->version + 1]);

                return $session->refresh();
            }

            $secondInnings = $this->summarize(
                LiveScoreDelivery::query()
                    ->where('match_id', $match->id)
                    ->where('innings_number', 2)
                    ->orderBy('sequence')
                    ->get()
            );
            $targetReached = $session->innings_number === 2
                && $session->target
                && $secondInnings['runs'] >= $session->target;
            $this->completeAutomatically($match, $session, $secondInnings, (bool) $targetReached);
            $session->completion_reason = 'manual';
            $session->version++;
            $session->save();
            $match->update(['player_of_match_id' => null]);
            $this->syncMatchScore($match, $session);

            return $session->refresh();
        });
    }

    private function summarize(Collection $deliveries): array
    {
        $result = [
            'runs' => 0,
            'wickets' => 0,
            'legal_balls' => 0,
            'overs' => '0.0',
            'extras' => ['wide' => 0, 'no_ball' => 0, 'bye' => 0, 'leg_bye' => 0, 'total' => 0],
            'batters' => [],
            'bowlers' => [],
            'fall_of_wickets' => [],
            'recent' => [],
            'partnership' => ['runs' => 0, 'balls' => 0],
            'current_over_number' => 1,
            'current_over' => [],
            'previous_over_bowler_id' => null,
        ];
        $bowlerOvers = [];
        $timeline = [];
        $partnershipRuns = 0;
        $partnershipBalls = 0;

        foreach ($deliveries as $delivery) {
            $overNumber = intdiv($result['legal_balls'], 6) + 1;
            $deliveryRuns = $delivery->batter_runs + $delivery->extra_runs;
            $result['runs'] += $deliveryRuns;
            $partnershipRuns += $deliveryRuns;
            $partnershipBalls += $delivery->legal_ball ? 1 : 0;
            $result['extras']['total'] += $delivery->extra_runs;
            if ($delivery->extra_type) {
                $result['extras'][$delivery->extra_type] += $delivery->extra_runs;
            }
            if ($delivery->legal_ball) {
                $result['legal_balls']++;
            }

            $strikerId = (int) $delivery->striker_id;
            if ($strikerId) {
                $result['batters'][$strikerId] ??= [
                    'id' => $strikerId,
                    'runs' => 0,
                    'balls' => 0,
                    'fours' => 0,
                    'sixes' => 0,
                    'out' => false,
                ];
                $batter = &$result['batters'][$strikerId];
                $batter['runs'] += $delivery->batter_runs;
                if ($delivery->extra_type !== 'wide') {
                    $batter['balls']++;
                }
                if ($delivery->batter_runs === 4) {
                    $batter['fours']++;
                } elseif ($delivery->batter_runs === 6) {
                    $batter['sixes']++;
                }
                unset($batter);
            }

            $bowlerId = (int) $delivery->bowler_id;
            if ($bowlerId) {
                $result['bowlers'][$bowlerId] ??= [
                    'id' => $bowlerId,
                    'runs' => 0,
                    'wickets' => 0,
                    'legal_balls' => 0,
                    'wides' => 0,
                    'no_balls' => 0,
                ];
                $bowler = &$result['bowlers'][$bowlerId];
                $bowler['runs'] += $delivery->batter_runs
                    + (in_array($delivery->extra_type, ['wide', 'no_ball'], true) ? $delivery->extra_runs : 0);
                $bowler['legal_balls'] += $delivery->legal_ball ? 1 : 0;
                $bowler['wides'] += $delivery->extra_type === 'wide' ? $delivery->extra_runs : 0;
                $bowler['no_balls'] += $delivery->extra_type === 'no_ball' ? $delivery->extra_runs : 0;
                $bowlerOvers[$bowlerId][$overNumber] ??= ['runs' => 0, 'legal_balls' => 0];
                $bowlerOvers[$bowlerId][$overNumber]['runs'] += $delivery->batter_runs
                    + (in_array($delivery->extra_type, ['wide', 'no_ball'], true) ? $delivery->extra_runs : 0);
                $bowlerOvers[$bowlerId][$overNumber]['legal_balls'] += $delivery->legal_ball ? 1 : 0;
                if ($delivery->is_wicket && ! in_array($delivery->dismissal_type, ['run_out'], true)) {
                    $bowler['wickets']++;
                }
                unset($bowler);
            }

            $timeline[] = [
                'id' => $delivery->id,
                'label' => $this->deliveryLabel($delivery),
                'commentary' => $delivery->commentary,
                'wicket' => $delivery->is_wicket,
                'legal_ball' => $delivery->legal_ball,
                'over_number' => $overNumber,
                'runs' => $delivery->batter_runs + $delivery->extra_runs,
            ];

            if ($delivery->is_wicket) {
                $result['wickets']++;
                $partnershipRuns = 0;
                $partnershipBalls = 0;
                if ($delivery->dismissed_player_id && isset($result['batters'][$delivery->dismissed_player_id])) {
                    $result['batters'][$delivery->dismissed_player_id]['out'] = true;
                }
                $result['fall_of_wickets'][] = [
                    'runs' => $result['runs'],
                    'wicket' => $result['wickets'],
                    'over' => $this->oversText($result['legal_balls']),
                    'player_id' => $delivery->dismissed_player_id,
                ];
            }
        }

        $result['overs'] = $this->oversText($result['legal_balls']);
        $result['partnership'] = [
            'runs' => $partnershipRuns,
            'balls' => $partnershipBalls,
        ];
        $result['current_over_number'] = intdiv($result['legal_balls'], 6) + 1;
        $result['current_over'] = array_values(array_filter(
            $timeline,
            fn (array $delivery) => $delivery['over_number'] === $result['current_over_number']
        ));
        if ($result['current_over_number'] > 1 && $result['current_over'] === []) {
            $lastLegalDelivery = $deliveries->last(fn (LiveScoreDelivery $delivery) => $delivery->legal_ball);
            $result['previous_over_bowler_id'] = $lastLegalDelivery?->bowler_id;
        }
        foreach ($result['bowlers'] as $bowlerId => &$bowler) {
            $bowler['maidens'] = collect($bowlerOvers[$bowlerId] ?? [])
                ->filter(fn (array $over) => $over['legal_balls'] === 6 && $over['runs'] === 0)
                ->count();
            $bowler['economy'] = $bowler['legal_balls'] > 0
                ? round($bowler['runs'] * 6 / $bowler['legal_balls'], 2)
                : 0;
        }
        unset($bowler);
        $result['batters'] = array_values($result['batters']);
        $result['bowlers'] = array_values($result['bowlers']);
        $result['recent'] = $deliveries
            ->slice(max(0, $deliveries->count() - 16))
            ->values()
            ->map(fn (LiveScoreDelivery $delivery) => collect($timeline)->firstWhere('id', $delivery->id))
            ->all();

        return $result;
    }

    private function overSummaries(Collection $deliveries, LiveScoreSession $session, Collection $playerNames): array
    {
        $overs = [];
        $inningsTotals = [];
        $legalBalls = [];

        foreach ($deliveries as $delivery) {
            $inningsNumber = (int) $delivery->innings_number;
            $overNumber = intdiv($legalBalls[$inningsNumber] ?? 0, 6) + 1;
            $key = $inningsNumber . ':' . $overNumber;
            $runs = (int) $delivery->batter_runs + (int) $delivery->extra_runs;

            $inningsTotals[$inningsNumber] ??= ['runs' => 0, 'wickets' => 0];
            $inningsTotals[$inningsNumber]['runs'] += $runs;
            $inningsTotals[$inningsNumber]['wickets'] += $delivery->is_wicket ? 1 : 0;
            $overs[$key] ??= [
                'innings_number' => $inningsNumber,
                'over_number' => $overNumber,
                'legal_balls' => 0,
                'runs' => 0,
                'score' => '',
                'tokens' => [],
                'commentary' => [],
                'bowler_id' => $delivery->bowler_id,
                'striker_id' => $delivery->striker_id,
            ];
            $overs[$key]['legal_balls'] += $delivery->legal_ball ? 1 : 0;
            $overs[$key]['runs'] += $runs;
            $overs[$key]['score'] = $inningsTotals[$inningsNumber]['runs'] . '-' . $inningsTotals[$inningsNumber]['wickets'];
            $overs[$key]['tokens'][] = $this->deliveryLabel($delivery);

            if (filled($delivery->commentary)) {
                $overs[$key]['commentary'][] = trim((string) $delivery->commentary);
            }

            if ($delivery->legal_ball) {
                $legalBalls[$inningsNumber] = ($legalBalls[$inningsNumber] ?? 0) + 1;
            }
        }

        return collect($overs)->map(function (array $over) use ($session, $playerNames) {
            $side = $over['innings_number'] === 1
                ? $session->first_innings_side
                : $this->oppositeSide($session->first_innings_side);
            $bowler = $playerNames->get($over['bowler_id']);
            $batter = $playerNames->get($over['striker_id']);
            $description = array_values(array_unique($over['commentary']));

            return [
                'side' => $side,
                'innings_number' => $over['innings_number'],
                'over' => $over['legal_balls'] === 6
                    ? $over['over_number'] . '.0'
                    : ($over['over_number'] - 1) . '.' . $over['legal_balls'],
                'score' => $over['score'],
                'runs' => implode(' ', $over['tokens']),
                'description' => $description
                    ? implode(' · ', $description)
                    : trim(($bowler ?: '') . ($bowler && $batter ? ' to ' : '') . ($batter ?: '')),
            ];
        })->values()->all();
    }

    private function syncMatchScore(CricketMatch $match, LiveScoreSession $session): void
    {
        $update = ['status' => $session->status === 'completed' ? 'completed' : 'live'];
        foreach ([1, 2] as $number) {
            $innings = $this->summarize(
                LiveScoreDelivery::query()
                    ->where('match_id', $match->id)
                    ->where('innings_number', $number)
                    ->get()
            );
            $side = $number === 1
                ? $session->first_innings_side
                : $this->oppositeSide($session->first_innings_side);

            if (! $side) {
                continue;
            }

            $prefix = $side === 'rcb' ? 'rcb' : 'opponent';
            $update[$prefix . '_score'] = $innings['runs'] . '-' . $innings['wickets'];
            $update[$prefix . '_overs'] = $innings['overs'];
            $update[$prefix . '_extras'] = $innings['extras']['total'];
        }

        $match->update($update);
    }

    private function completeAutomatically(CricketMatch $match, LiveScoreSession $session, array $secondInnings, bool $targetReached): void
    {
        $firstRuns = $this->summarize(
            LiveScoreDelivery::query()
                ->where('match_id', $match->id)
                ->where('innings_number', 1)
                ->get()
        )['runs'];

        $winnerSide = $targetReached
            ? $session->batting_side
            : ($secondInnings['runs'] > $firstRuns
                ? $this->oppositeSide($session->first_innings_side)
                : ($secondInnings['runs'] < $firstRuns ? $session->first_innings_side : 'tie'));

        $winner = $winnerSide === 'tie' ? null : $this->teamForSide($match, $winnerSide);
        $rcb = Team::query()->where('is_rcb', true)->first();
        $result = $winnerSide === 'tie'
            ? 'Match tied'
            : ($this->nameForSide($match, $winnerSide) . ' won');

        if ($targetReached) {
            $result = $this->nameForSide($match, $winnerSide) . ' won by ' . max(0, 10 - $secondInnings['wickets']) . ' wickets';
        } elseif ($secondInnings['runs'] !== $firstRuns) {
            $result = $this->nameForSide($match, $winnerSide) . ' won by ' . abs($firstRuns - $secondInnings['runs']) . ' runs';
        }

        $session->status = 'completed';
        $session->completion_reason = 'delivery';
        $session->completed_at = now();
        $match->update([
            'status' => 'completed',
            'winner_team_id' => $winner?->id,
            'won' => $winner && $rcb ? ((int) $winner->id === (int) $rcb->id) : null,
            'result_text' => $result,
        ]);
    }

    private function lockedSession(CricketMatch $match): LiveScoreSession
    {
        $session = LiveScoreSession::query()
            ->where('match_id', $match->id)
            ->lockForUpdate()
            ->first();

        if (! $session) {
            throw ValidationException::withMessages(['match' => 'Start live scoring before changing the score.']);
        }

        return $session;
    }

    private function assertPlayerForSide(CricketMatch $match, string $side, int $playerId): void
    {
        $allowed = $this->playersForSide($match, $side)->contains('id', $playerId);

        if (! $allowed) {
            throw ValidationException::withMessages([
                'player' => 'The selected player is not available for this side.',
            ]);
        }
    }

    private function assertBowlerAvailable(CricketMatch $match, LiveScoreSession $session, int $playerId): void
    {
        $this->assertPlayerForSide($match, $this->oppositeSide($session->batting_side), $playerId);

        $deliveries = LiveScoreDelivery::query()
            ->where('match_id', $match->id)
            ->where('innings_number', $session->innings_number)
            ->orderBy('sequence')
            ->get();
        $legalBalls = $deliveries->where('legal_ball', true)->count();

        if ($session->bowler_id && (int) $session->bowler_id !== $playerId && $legalBalls % 6 !== 0) {
            throw ValidationException::withMessages([
                'bowler_id' => 'The bowler can only be changed at the end of an over.',
            ]);
        }

        $maxBowlerOvers = $session->max_overs >= 10 && $session->max_overs <= 15
            ? 3
            : max(1, (int) ceil($session->max_overs / 5));
        $bowlerLegalBalls = $deliveries
            ->where('bowler_id', $playerId)
            ->where('legal_ball', true)
            ->count();
        if ($bowlerLegalBalls >= $maxBowlerOvers * 6 && (int) $session->bowler_id !== $playerId) {
            throw ValidationException::withMessages([
                'bowler_id' => 'This bowler has reached the over limit for this match.',
            ]);
        }

        if (! $session->bowler_id && $legalBalls > 0 && $legalBalls % 6 === 0) {
            $lastLegalDelivery = $deliveries->last(fn (LiveScoreDelivery $delivery) => $delivery->legal_ball);
            if ((int) $lastLegalDelivery?->bowler_id === $playerId) {
                throw ValidationException::withMessages([
                    'bowler_id' => 'The same bowler cannot bowl consecutive overs.',
                ]);
            }
        }
    }

    private function teamForSide(CricketMatch $match, string $side): ?Team
    {
        $match->loadMissing('opponentTeam');

        return $side === 'rcb'
            ? Team::query()->where('is_rcb', true)->first()
            : $match->opponentTeam;
    }

    private function nameForSide(CricketMatch $match, string $side): string
    {
        return $side === 'rcb'
            ? (Team::query()->where('is_rcb', true)->first()?->display_name ?? 'Real Challenger Boys')
            : $match->display_opponent_name;
    }

    private function oppositeSide(string $side): string
    {
        return $side === 'rcb' ? 'opponent' : 'rcb';
    }

    private function oversText(int $legalBalls): string
    {
        return intdiv($legalBalls, 6) . '.' . ($legalBalls % 6);
    }

    private function deliveryLabel(LiveScoreDelivery $delivery): string
    {
        if ($delivery->is_wicket) {
            return 'W';
        }

        return match ($delivery->extra_type) {
            'wide' => ($delivery->extra_runs > 1 ? ($delivery->extra_runs - 1) . '+' : '') . 'wd',
            'no_ball' => ($delivery->batter_runs + $delivery->extra_runs > 1
                ? ($delivery->batter_runs + $delivery->extra_runs - 1) . '+nb'
                : 'nb'),
            'bye' => $delivery->extra_runs . 'B',
            'leg_bye' => $delivery->extra_runs . 'Lb',
            default => (string) $delivery->batter_runs,
        };
    }
}
