<?php

namespace App\Http\Controllers;

use App\Models\CricketMatch;
use App\Models\NewsPost;
use App\Models\Player;
use App\Models\Slider;
use App\Models\Sponsor;
use App\Models\Team;

class HomeController extends Controller
{
    public function index()
    {
        $players = Player::query()
            ->where('frontend_show', 1)
            ->orderByDesc('is_captain')
            ->orderByDesc('is_vice_captain')
            ->orderBy('id');

        if (($rcbTeam = Team::where('is_rcb', 1)->first())) {
            $players->where('team_id', $rcbTeam->id);
        }

        return view('frontend.home', [
            'sliders' => Slider::query()->where('is_active', 1)->orderBy('sort_order')->orderBy('id')->get(),
            'liveMatches' => CricketMatch::query()
                ->with(['opponentTeam', 'liveScoreSession', 'tossWinner'])
                ->where('status', 'live')
                ->orderByDesc('match_number')
                ->orderByDesc('match_date')
                ->take(3)
                ->get(),
            'latestResults' => CricketMatch::with('opponentTeam')->completed()->take(3)->get(),
            'upcomingMatches' => CricketMatch::with('opponentTeam')->upcoming()->take(3)->get(),
            'latestNews' => NewsPost::orderByDesc('published_at')->take(3)->get(),
            'players' => $players->take(12)->get(),
            'sponsors' => Sponsor::orderBy('sort_order')->get(),
        ]);
    }
}
