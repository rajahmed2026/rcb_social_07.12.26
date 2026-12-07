<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LiveScoreDelivery extends Model
{
    protected $fillable = [
        'match_id',
        'innings_number',
        'sequence',
        'batting_side',
        'striker_id',
        'non_striker_id',
        'bowler_id',
        'batter_runs',
        'extra_type',
        'extra_runs',
        'is_wicket',
        'dismissal_type',
        'dismissed_player_id',
        'fielder_id',
        'legal_ball',
        'commentary',
        'idempotency_token',
        'created_by',
    ];

    protected $casts = [
        'innings_number' => 'integer',
        'sequence' => 'integer',
        'batter_runs' => 'integer',
        'extra_runs' => 'integer',
        'is_wicket' => 'boolean',
        'legal_ball' => 'boolean',
    ];

    public function match()
    {
        return $this->belongsTo(CricketMatch::class, 'match_id');
    }

    public function striker()
    {
        return $this->belongsTo(Player::class, 'striker_id');
    }

    public function bowler()
    {
        return $this->belongsTo(Player::class, 'bowler_id');
    }
}
