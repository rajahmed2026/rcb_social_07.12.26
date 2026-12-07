<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CricketMatch;
use App\Models\Player;
use App\Models\Team;
use App\Models\User;
use App\Services\LiveScoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class LiveScoringController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeLiveScoring($request);

        $liveCount = CricketMatch::query()->where('status', 'live')->count();
        $upcomingCount = CricketMatch::query()->where('status', 'upcoming')->count();
        $matches = CricketMatch::query()
            ->whereIn('status', ['live', 'upcoming'])
            ->with(['opponentTeam', 'liveScoreSession'])
            ->orderByRaw("CASE WHEN status = 'live' THEN 0 ELSE 1 END")
            ->orderByDesc('match_date')
            ->paginate(15);
        $rcbTeam = Team::query()->where('is_rcb', true)->first();

        return view('backend.live-scores.index', compact('matches', 'liveCount', 'upcomingCount', 'rcbTeam'));
    }

    public function console(Request $request, CricketMatch $match, LiveScoringService $service)
    {
        $this->authorizeLiveScoring($request);
        $match->loadMissing(['opponentTeam', 'tournament']);

        $playerOptions = [
            'rcb' => $service->playersForSide($match, 'rcb')->map(fn (Player $player) => [
                'id' => $player->id,
                'name' => $player->display_name,
                'photo' => $player->photo_url,
            ])->values(),
            'opponent' => $service->playersForSide($match, 'opponent')->map(fn (Player $player) => [
                'id' => $player->id,
                'name' => $player->display_name,
                'photo' => $player->photo_url,
            ])->values(),
        ];

        return view('backend.live-scores.console', [
            'match' => $match,
            'playerOptions' => $playerOptions,
            'snapshot' => $service->snapshot($match),
            'rcbTeam' => Team::query()->where('is_rcb', true)->first(),
        ]);
    }

    public function state(Request $request, CricketMatch $match, LiveScoringService $service): JsonResponse
    {
        $this->authorizeLiveScoring($request);

        return response()->json($service->snapshot($match));
    }

    public function start(Request $request, CricketMatch $match, LiveScoringService $service): JsonResponse
    {
        $this->authorizeLiveScoring($request);
        $data = $request->validate([
            'batting_side' => ['required', 'in:rcb,opponent'],
            'max_overs' => ['required', 'integer', 'min:1', 'max:50'],
            'striker_id' => ['nullable', 'integer', 'exists:players,id'],
            'non_striker_id' => ['nullable', 'integer', 'exists:players,id'],
            'bowler_id' => ['nullable', 'integer', 'exists:players,id'],
            'toss_winner_side' => ['nullable', 'in:rcb,opponent'],
            'toss_decision' => ['nullable', 'in:bat,bowl'],
        ]);

        if (! empty($data['toss_winner_side']) && empty($data['toss_decision'])) {
            throw ValidationException::withMessages(['toss_decision' => 'Choose whether the toss winner bats or bowls.']);
        }

        $service->start($match, $data);

        return response()->json($service->snapshot($match));
    }

    public function toss(Request $request, CricketMatch $match, LiveScoringService $service): JsonResponse
    {
        $this->authorizeLiveScoring($request);
        $data = $request->validate([
            'toss_winner_side' => ['nullable', 'in:rcb,opponent'],
            'toss_decision' => ['nullable', 'in:bat,bowl'],
        ]);

        if (! empty($data['toss_winner_side']) && empty($data['toss_decision'])) {
            throw ValidationException::withMessages(['toss_decision' => 'Choose whether the toss winner bats or bowls.']);
        }

        $service->updateToss($match, $data);

        return response()->json($service->snapshot($match));
    }

    public function crease(Request $request, CricketMatch $match, LiveScoringService $service): JsonResponse
    {
        $this->authorizeLiveScoring($request);
        $data = $request->validate([
            'striker_id' => ['present', 'nullable', 'integer', 'exists:players,id'],
            'non_striker_id' => ['present', 'nullable', 'integer', 'exists:players,id'],
            'bowler_id' => ['present', 'nullable', 'integer', 'exists:players,id'],
        ]);
        $service->updateCrease($match, $data);

        return response()->json($service->snapshot($match));
    }

    public function delivery(Request $request, CricketMatch $match, LiveScoringService $service): JsonResponse
    {
        $this->authorizeLiveScoring($request);
        $data = $request->validate([
            'batter_runs' => ['required', 'integer', 'min:0', 'max:6'],
            'extra_type' => ['nullable', 'in:wide,no_ball,bye,leg_bye'],
            'extra_runs' => ['required', 'integer', 'min:0', 'max:6'],
            'is_wicket' => ['required', 'boolean'],
            'dismissal_type' => ['nullable', 'in:bowled,caught,lbw,run_out,stumped,caught_and_bowled,hit_wicket'],
            'dismissed_player_id' => ['nullable', 'integer', 'exists:players,id'],
            'fielder_id' => ['nullable', 'integer', 'exists:players,id'],
            'commentary' => ['nullable', 'string', 'max:255'],
            'idempotency_token' => ['nullable', 'uuid'],
        ]);

        if ($data['is_wicket'] && empty($data['dismissal_type'])) {
            throw ValidationException::withMessages(['dismissal_type' => 'Choose a dismissal type for a wicket.']);
        }

        if (in_array($data['extra_type'] ?? null, ['wide', 'bye', 'leg_bye'], true) && $data['batter_runs'] > 0) {
            throw ValidationException::withMessages(['batter_runs' => 'This extra cannot also be counted as batter runs.']);
        }

        $user = $request->attributes->get('adminUser');
        $service->recordDelivery($match, $data, (int) $user->id);

        return response()->json($service->snapshot($match));
    }

    public function undo(Request $request, CricketMatch $match, LiveScoringService $service): JsonResponse
    {
        $this->authorizeLiveScoring($request);
        $service->undo($match);

        return response()->json($service->snapshot($match));
    }

    public function secondInnings(Request $request, CricketMatch $match, LiveScoringService $service): JsonResponse
    {
        $this->authorizeLiveScoring($request);
        $data = $request->validate([
            'striker_id' => ['required', 'integer', 'exists:players,id'],
            'non_striker_id' => ['required', 'integer', 'exists:players,id', 'different:striker_id'],
            'bowler_id' => ['required', 'integer', 'exists:players,id'],
        ]);
        $service->startSecondInnings($match, $data);

        return response()->json($service->snapshot($match));
    }

    public function note(Request $request, CricketMatch $match, LiveScoringService $service): JsonResponse
    {
        $this->authorizeLiveScoring($request);
        $data = $request->validate(['note' => ['nullable', 'string', 'max:2000']]);
        $service->updateNote($match, $data['note'] ?? null);

        return response()->json($service->snapshot($match));
    }

    public function finish(Request $request, CricketMatch $match, LiveScoringService $service): JsonResponse
    {
        $this->authorizeLiveScoring($request);
        $data = $request->validate([
            'player_of_match_id' => ['nullable', 'integer', 'exists:players,id'],
        ]);
        $service->finish($match, $data);

        return response()->json($service->snapshot($match));
    }

    private function authorizeLiveScoring(Request $request): void
    {
        $user = $request->attributes->get('adminUser');

        abort_unless(
            $user instanceof User && ($user->isSuperAdmin() || $user->hasPermission('scoreboards.live')),
            403
        );
    }
}
