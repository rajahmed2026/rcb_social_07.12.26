<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CricketMatch;
use App\Models\Player;
use App\Models\Team;
use App\Models\Tournament;
use Illuminate\Http\Request;

class SquadController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->get('search', ''));
        $status = (string) $request->get('status', '');
        $limit = in_array((int) $request->get('limit', 10), [10, 25, 50, 100]) ? (int) $request->get('limit', 10) : 10;

        $query = CricketMatch::with('tournament')->has('squad');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('opponent_name', 'like', "%{$search}%")
                    ->orWhere('opponent_name_bn', 'like', "%{$search}%")
                    ->orWhere('match_name', 'like', "%{$search}%");
            });
        }

        if (in_array($status, ['upcoming', 'completed', 'live', 'abandoned'])) {
            $query->where('status', $status);
        }

        $matches = $query->orderByDesc('match_number')
            ->orderByDesc('match_date')
            ->paginate($limit)
            ->appends($request->query());

        return view('backend.squads.index', [
            'matches' => $matches,
            'filterSearch' => $search,
            'filterStatus' => $status,
            'filterLimit' => $limit,
        ]);
    }

    public function create()
    {
        $tournaments = Tournament::with(['matches' => fn ($q) => $q->with('squad')->orderByDesc('match_number')])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $playersByTeam = Player::whereNotNull('team_id')
            ->orderBy('id')
            ->get()
            ->groupBy('team_id')
            ->map(fn ($players) => $players
                ->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'role' => $p->role])
                ->values()
                ->all())
            ->all();

        return view('backend.squads.create', [
            'tournaments' => $tournaments,
            'playersByTeam' => $playersByTeam,
            'rcbTeam' => Team::where('is_rcb', 1)->first(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'match_id' => ['required', 'integer'],
            'player_ids' => ['required', 'array', 'min:1', 'max:11'],
            'player_ids.*' => ['integer', 'distinct', 'exists:players,id'],
            'extra_ids' => ['nullable', 'array', 'max:3'],
            'extra_ids.*' => ['integer', 'distinct', 'exists:players,id'],
        ]);

        if (!empty($data['extra_ids']) && count($data['player_ids']) !== 11) {
            return back()->withErrors(['player_ids' => 'Select all 11 Playing XI players before adding extras.'])->withInput();
        }
        if (array_intersect($data['player_ids'], $data['extra_ids'] ?? [])) {
            return back()->withErrors(['extra_ids' => 'Extra players cannot also be in the Playing XI.'])->withInput();
        }

        $match = CricketMatch::findOrFail($data['match_id']);
        $allPlayerIds = array_merge($data['player_ids'], $data['extra_ids'] ?? []);
        $selectedTeamIds = Player::whereIn('id', $allPlayerIds)
            ->pluck('team_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
        $rcbTeamId = (int) Team::where('is_rcb', 1)->value('id');
        $matchTeamIds = array_values(array_filter([$rcbTeamId, (int) $match->opponent_team_id]));

        if (count($selectedTeamIds) !== 1 || !in_array($selectedTeamIds[0], $matchTeamIds, true)) {
            return back()->withErrors(['player_ids' => 'Select players from one of the teams in this match.'])->withInput();
        }

        $existingSquadTeamIds = $match->squad()
            ->pluck('players.team_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->all();
        if (in_array($selectedTeamIds[0], $existingSquadTeamIds, true)) {
            return back()->withErrors(['player_ids' => 'This team already has a squad. Use Edit Squad to change it.'])->withInput();
        }

        $sync = [];
        foreach (array_slice(array_map('intval', $data['player_ids']), 0, 11) as $index => $id) {
            $sync[$id] = ['squad_type' => 'playing', 'position' => $index + 1];
        }
        foreach (array_slice(array_map('intval', $data['extra_ids'] ?? []), 0, 3) as $index => $id) {
            if (!isset($sync[$id])) {
                $sync[$id] = ['squad_type' => 'extra', 'position' => 12 + $index];
            }
        }
        $match->squad()->syncWithoutDetaching($sync);

        return redirect()->route('admin.squads.create')->with('success', __('site.admin.saved'));
    }

    public function edit(CricketMatch $match)
    {
        $rcbTeam = Team::where('is_rcb', 1)->first();
        $opponentTeam = $match->opponentTeam ?? ($match->opponent_team_id ? Team::find($match->opponent_team_id) : null);

        $squadIds = $match->squad()
            ->wherePivot('squad_type', 'playing')
            ->pluck('players.id')
            ->map(fn ($id) => (int) $id)
            ->all();
        $extraIds = $match->squad()
            ->wherePivot('squad_type', 'extra')
            ->orderByPivot('position')
            ->pluck('players.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $teamPanels = [];

        foreach ([['key' => 'rcb', 'team' => $rcbTeam], ['key' => 'opponent', 'team' => $opponentTeam]] as $entry) {
            if (!$entry['team']) {
                continue;
            }

            $players = Player::where('team_id', $entry['team']->id)
                ->orderByDesc('is_captain')
                ->orderByDesc('is_vice_captain')
                ->orderBy('id')
                ->get()
                ->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'role' => $p->role])
                ->values()
                ->all();

            $teamPanels[] = [
                'key' => $entry['key'],
                'id' => $entry['team']->id,
                'name' => $entry['team']->display_name,
                'players' => $players,
                'selected' => array_values(array_intersect(array_column($players, 'id'), $squadIds)),
                'extras' => array_values(array_intersect(array_column($players, 'id'), $extraIds)),
            ];
        }

        return view('backend.squads.form', [
            'match' => $match,
            'teamPanels' => $teamPanels,
            'squadIds' => $squadIds,
        ]);
    }

    public function update(Request $request, CricketMatch $match)
    {
        $validated = $request->validate([
            'squad' => ['required', 'array'],
            'squad.*' => ['array', 'max:11'],
            'squad.*.*' => ['integer', 'distinct', 'exists:players,id'],
            'extras' => ['nullable', 'array'],
            'extras.*' => ['array', 'max:3'],
            'extras.*.*' => ['integer', 'distinct', 'exists:players,id'],
        ]);

        foreach (($validated['extras'] ?? []) as $key => $extraPlayers) {
            if ($extraPlayers && count($validated['squad'][$key] ?? []) !== 11) {
                return back()->withErrors(['extras' => 'Select all 11 Playing XI players before adding extras.'])->withInput();
            }
            if (array_intersect($validated['squad'][$key] ?? [], $extraPlayers)) {
                return back()->withErrors(['extras' => 'Extra players cannot also be in the Playing XI.'])->withInput();
            }
        }

        $sync = [];
        foreach ((array) $request->input('squad', []) as $key => $group) {
            foreach (array_slice(array_map('intval', (array) $group), 0, 11) as $index => $id) {
                if ($id) {
                    $sync[$id] = ['squad_type' => 'playing', 'position' => $index + 1];
                }
            }
        }
        foreach ((array) $request->input('extras', []) as $key => $group) {
            foreach (array_slice(array_map('intval', (array) $group), 0, 3) as $index => $id) {
                if ($id && !isset($sync[$id])) {
                    $sync[$id] = ['squad_type' => 'extra', 'position' => 12 + $index];
                }
            }
        }
        $match->squad()->sync($sync);

        return redirect()->route('admin.squads.index')->with('success', __('site.admin.saved'));
    }

    public function destroy(CricketMatch $match)
    {
        $match->squad()->detach();

        return redirect()->route('admin.squads.index')->with('success', __('site.admin.deleted'));
    }
}
