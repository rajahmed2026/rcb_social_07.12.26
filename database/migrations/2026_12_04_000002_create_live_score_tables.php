<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('live_score_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id')->unique();
            $table->string('status', 20)->default('setup');
            $table->string('completion_reason', 20)->nullable();
            $table->unsignedTinyInteger('innings_number')->default(1);
            $table->unsignedTinyInteger('max_overs')->default(15);
            $table->string('batting_side', 10)->nullable();
            $table->string('first_innings_side', 10)->nullable();
            $table->unsignedInteger('target')->nullable();
            $table->foreignId('striker_id')->nullable();
            $table->foreignId('non_striker_id')->nullable();
            $table->foreignId('bowler_id')->nullable();
            $table->foreignId('toss_winner_id')->nullable();
            $table->string('toss_decision', 10)->nullable();
            $table->text('note')->nullable();
            $table->unsignedInteger('version')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('live_score_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id');
            $table->unsignedTinyInteger('innings_number');
            $table->unsignedInteger('sequence');
            $table->string('batting_side', 10);
            $table->foreignId('striker_id')->nullable();
            $table->foreignId('non_striker_id')->nullable();
            $table->foreignId('bowler_id')->nullable();
            $table->unsignedTinyInteger('batter_runs')->default(0);
            $table->string('extra_type', 10)->nullable();
            $table->unsignedTinyInteger('extra_runs')->default(0);
            $table->boolean('is_wicket')->default(false);
            $table->string('dismissal_type', 20)->nullable();
            $table->foreignId('dismissed_player_id')->nullable();
            $table->foreignId('fielder_id')->nullable();
            $table->boolean('legal_ball')->default(true);
            $table->text('commentary')->nullable();
            $table->string('idempotency_token', 36)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['match_id', 'innings_number', 'sequence']);
            $table->unique(['match_id', 'idempotency_token']);
            $table->index(['match_id', 'innings_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('live_score_deliveries');
        Schema::dropIfExists('live_score_sessions');
    }
};
