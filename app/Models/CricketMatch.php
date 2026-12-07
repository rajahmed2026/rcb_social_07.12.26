<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CricketMatch extends Model
{
    protected $table = 'matches';

    protected $fillable = [
        'match_number',
        'match_name',
        'match_time',
        'match_info',
        'tournament_id',
        'opponent_team_id',
        'opponent_name',
        'opponent_name_bn',
        'opponent_short_name',
        'opponent_logo',
        'venue',
        'match_date',
        'status',
        'format',
        'rcb_score',
        'rcb_overs',
        'rcb_extras',
        'opponent_score',
        'opponent_overs',
        'opponent_extras',
        'result_text',
        'won',
        'toss_winner_id',
        'toss_elected',
        'winner_team_id',
        'player_of_match_id',
    ];

    protected $casts = [
        'match_date' => 'datetime',
        'won' => 'boolean',
    ];

    public function tournament()
    {
        return $this->belongsTo(Tournament::class);
    }

    public function opponentTeam()
    {
        return $this->belongsTo(Team::class, 'opponent_team_id');
    }

    public function squad()
    {
        return $this->belongsToMany(Player::class, 'match_squad', 'match_id', 'player_id')
            ->withPivot(['squad_type', 'position'])
            ->withTimestamps()
            ->orderByPivot('position');
    }

    public function stats()
    {
        return $this->hasMany(MatchPlayerStat::class, 'match_id')->orderBy('sort_order')->orderBy('id');
    }

    public function fow()
    {
        return $this->hasMany(MatchFallOfWicket::class, 'match_id')->orderBy('sort_order')->orderBy('id');
    }

    public function commentary()
    {
        return $this->hasMany(MatchCommentary::class, 'match_id')->orderBy('sort_order')->orderBy('id');
    }

    public function tossWinner()
    {
        return $this->belongsTo(Team::class, 'toss_winner_id');
    }

    public function playerOfMatch()
    {
        return $this->belongsTo(Player::class, 'player_of_match_id');
    }

    public function matchExtras()
    {
        return $this->hasMany(MatchExtra::class, 'match_id');
    }

    public function liveScoreSession()
    {
        return $this->hasOne(LiveScoreSession::class, 'match_id');
    }

    public function hasStartedLiveInningsFor(string $side): bool
    {
        $session = $this->liveScoreSession;

        if (! $session || ! $session->first_innings_side) {
            return true;
        }

        if ($session->first_innings_side === $side) {
            return true;
        }

        $secondInningsSide = $session->first_innings_side === 'rcb' ? 'opponent' : 'rcb';

        return $session->innings_number >= 2 && $side === $secondInningsSide;
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', 'completed')->orderByDesc('match_number')->orderByDesc('match_date');
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('status', 'upcoming')->orderByDesc('match_number')->orderByDesc('match_date');
    }

    public function getDisplayOpponentNameAttribute(): string
    {
        if ($this->opponentTeam) {
            return $this->opponentTeam->display_name;
        }

        if (app()->getLocale() === 'bn' && $this->opponent_name_bn) {
            return $this->opponent_name_bn;
        }

        return Team::formatDisplayName((string) $this->opponent_name);
    }

    public function getDisplayMatchNameAttribute(): string
    {
        $name = $this->match_name ?: (__('site.rcb_team_name') . ' ' . __('site.vs') . ' ' . $this->display_opponent_name);

        if (app()->getLocale() !== 'bn' || ! $this->match_name) {
            return $name;
        }

        $name = str_ireplace('Real Challenger Boys', __('site.rcb_team_name'), $name);
        $name = preg_replace('/\bRCB\b/i', 'আরসিবি', $name) ?? $name;
        $name = preg_replace('/\s+vs\s+/i', ' ' . __('site.vs') . ' ', $name) ?? $name;

        if ($this->opponent_name && $this->display_opponent_name !== $this->opponent_name) {
            $name = str_ireplace($this->opponent_name, $this->display_opponent_name, $name);
        }

        if ($this->match_date) {
            $englishMonth = $this->match_date->format('F');
            $localizedMonth = $this->match_date->translatedFormat('F');
            $name = preg_replace('/\b' . preg_quote($englishMonth, '/') . '\b/i', $localizedMonth, $name) ?? $name;
        }

        return $name;
    }

    public function getDisplayResultTextAttribute(): string
    {
        $result = trim((string) $this->result_text);

        if ($result === '') {
            return '';
        }

        if (preg_match('/\bwon\s+by\s+(\d+)\s+(runs?|wickets?)\b/i', $result, $matches) === 1 && $this->won !== null) {
            $winner = $this->won ? __('site.rcb_team_name') : $this->display_opponent_name;
            $key = str_starts_with(strtolower($matches[2]), 'run') ? 'won_by_runs' : 'won_by_wickets';
            $count = str_starts_with(strtolower($matches[2]), 'run') ? 'runs' : 'wickets';

            return __('site.match_result.' . $key, [
                'team' => $winner,
                $count => $matches[1],
            ]);
        }

        if (preg_match('/\b(?:match\s+)?tied\b/i', $result) === 1) {
            return __('site.match_result.tied');
        }

        if (preg_match('/\bwon\b/i', $result) === 1 && $this->won !== null) {
            $winner = $this->won ? __('site.rcb_team_name') : $this->display_opponent_name;

            return __('site.match_result.won', ['team' => $winner]);
        }

        return $result;
    }

    public function getFullMatchNameAttribute(): string
    {
        $name = $this->match_name ?: ('Match ' . $this->match_number . ': RCB vs ' . $this->display_opponent_name);
        $month = $this->match_date ? $this->match_date->format('F-Y') : '';

        return trim($name . ($month ? '; ' . $month : ''), '; ');
    }

    public function getScoreboardRouteKeyAttribute(): string
    {
        return ($this->match_number ?: $this->id) . '-' . Str::slug($this->full_match_name, '-');
    }

    public function getOpponentLogoUrlAttribute(): ?string
    {
        $teamLogo = $this->opponentTeam?->logo_url;

        if ($teamLogo) {
            return $teamLogo;
        }

        return $this->opponent_logo ? asset($this->opponent_logo) : null;
    }

    public function getRcbLogoUrlAttribute(): string
    {
        static $logo = null;

        if ($logo === null) {
            $logo = (string) (Team::where('is_rcb', 1)->value('logo') ?? '');
        }

        return $logo !== '' ? asset($logo) : asset('images/teams/real-challenger-boys.webp');
    }

    public function getResultLabelAttribute(): string
    {
        if ($this->status === 'completed') {
            return $this->display_result_text ?: __('site.match_result.pending');
        }

        return __('site.match_status.' . $this->status, [], app()->getLocale());
    }
}
