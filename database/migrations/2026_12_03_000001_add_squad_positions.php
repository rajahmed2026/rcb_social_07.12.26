<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('match_squad', function (Blueprint $table) {
            $table->string('squad_type', 20)->default('playing')->after('player_id');
            $table->unsignedTinyInteger('position')->default(0)->after('squad_type');
        });
    }

    public function down(): void
    {
        Schema::table('match_squad', function (Blueprint $table) {
            $table->dropColumn(['squad_type', 'position']);
        });
    }
};
