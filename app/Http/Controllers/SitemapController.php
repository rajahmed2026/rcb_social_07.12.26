<?php

namespace App\Http\Controllers;

use App\Models\NewsPost;
use App\Models\Player;
use App\Models\Team;
use App\Models\CricketMatch;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    public function sitemap(): Response
    {
        $urls = Cache::remember('sitemap.urls.v2', now()->addHour(), fn () => $this->buildUrls());

        return response()
            ->view('sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    private function buildUrls(): array
    {
        $urls = [];

        $static = [
            'home' => '1.0',
            'fixtures.index' => '0.9',
            'players.index' => '0.9',
            'news.index' => '0.9',
            'pages.teams' => '0.8',
            'pages.gallery' => '0.7',
            'pages.gallery-videos' => '0.6',
            'pages.records' => '0.7',
            'sponsors.index' => '0.6',
            'pages.about' => '0.7',
            'pages.contact' => '0.6',
            'be-a-player.create' => '0.6',
        ];

        foreach ($static as $name => $priority) {
            $urls[] = [
                'loc' => route($name),
                'lastmod' => null,
                'priority' => $priority,
            ];
        }

        NewsPost::query()
            ->whereNotNull('published_at')
            ->orderByDesc('published_at')
            ->get(['id', 'slug', 'published_at', 'updated_at'])
            ->each(function (NewsPost $post) use (&$urls) {
                $urls[] = [
                    'loc' => route('news.show', $post),
                    'lastmod' => ($post->updated_at ?? $post->published_at)?->toAtomString(),
                    'priority' => '0.8',
                ];
            });

        Player::query()
            ->orderBy('id')
            ->get(['id', 'name', 'updated_at'])
            ->each(function (Player $player) use (&$urls) {
                $urls[] = [
                    'loc' => route('players.profile', $player),
                    'lastmod' => $player->updated_at?->toAtomString(),
                    'priority' => '0.6',
                ];
            });

        Team::query()
            ->orderBy('id')
            ->get(['id', 'slug', 'updated_at'])
            ->each(function (Team $team) use (&$urls) {
                $urls[] = [
                    'loc' => route('teams.profile', $team->slug),
                    'lastmod' => $team->updated_at?->toAtomString(),
                    'priority' => '0.6',
                ];
            });

        CricketMatch::query()
            ->with('opponentTeam:id,name,name_bn,slug,short_name,short_name_bn')
            ->whereIn('status', ['upcoming', 'live', 'completed'])
            ->orderByDesc('match_date')
            ->get([
                'id',
                'match_number',
                'match_name',
                'match_date',
                'opponent_team_id',
                'opponent_name',
                'opponent_name_bn',
                'updated_at',
                'status',
            ])
            ->each(function (CricketMatch $match) use (&$urls) {
                $urls[] = [
                    'loc' => route('scoreboard.show', $match->scoreboard_route_key),
                    'lastmod' => $match->updated_at?->toAtomString(),
                    'priority' => '0.8',
                ];
            });

        return $urls;
    }

    public function robots(): Response
    {
        $content = "User-agent: *\n"
            . "Allow: /\n"
            . "Disallow: /admin\n"
            . "Disallow: /search\n"
            . "\n"
            . 'Sitemap: ' . url('/sitemap.xml') . "\n";

        return response($content, 200)->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
