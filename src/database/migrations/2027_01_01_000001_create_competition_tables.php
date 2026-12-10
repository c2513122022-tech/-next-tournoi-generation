<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('groups', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->timestamps();
        });
        Schema::create('teams', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $t->foreignId('group_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('access_code')->unique();
            $t->string('club')->nullable();
            $t->string('manager')->nullable();
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->string('city')->nullable();
            $t->text('notes')->nullable();
            $t->unsignedInteger('expected_cents')->default(0);
            $t->unsignedInteger('paid_cents')->default(0);
            $t->string('payment_method')->nullable();
            $t->text('payment_notes')->nullable();
            $t->timestamps();
        });
        Schema::create('players', function (Blueprint $t) {
            $t->id();
            $t->foreignId('team_id')->constrained()->cascadeOnDelete();
            $t->string('first_name');
            $t->string('last_name');
            $t->unsignedInteger('number')->nullable();
            $t->string('position')->nullable();
            $t->date('birth_date')->nullable();
            $t->string('license')->nullable();
            $t->timestamps();
        });
        Schema::create('games', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $t->foreignId('group_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('home_team_id')->nullable()->constrained('teams')->nullOnDelete();
            $t->foreignId('away_team_id')->nullable()->constrained('teams')->nullOnDelete();
            $t->string('phase')->default('group');
            $t->unsignedInteger('round')->default(1);
            $t->dateTime('starts_at')->nullable();
            $t->dateTime('ends_at')->nullable();
            $t->unsignedInteger('field')->nullable();
            $t->unsignedInteger('home_score')->nullable();
            $t->unsignedInteger('away_score')->nullable();
            $t->boolean('played')->default(false);
            $t->timestamps();
        });
        Schema::create('game_goals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('game_id')->constrained()->cascadeOnDelete();
            $t->foreignId('player_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('team_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('minute')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['game_goals', 'games', 'players', 'teams', 'groups'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
