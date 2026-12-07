<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LiveScoreSession extends Model
{
    protected $fillable = [
        'match_id',
        'status',
        'completion_reason',
        'innings_number',
        'max_overs',
        'batting_side',
        'first_innings_side',
        'target',
        'striker_id',
        'non_striker_id',
        'bowler_id',
        'toss_winner_id',
        'toss_decision',
        'note',
        'version',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'innings_number' => 'integer',
        'max_overs' => 'integer',
        'target' => 'integer',
        'version' => 'integer',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function match()
    {
        return $this->belongsTo(CricketMatch::class, 'match_id');
    }

    public function deliveries()
    {
        return $this->hasMany(LiveScoreDelivery::class, 'match_id', 'match_id')
            ->orderBy('innings_number')
            ->orderBy('sequence');
    }
}
