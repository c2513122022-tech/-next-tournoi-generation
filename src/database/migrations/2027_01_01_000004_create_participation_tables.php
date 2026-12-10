<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registrations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('email');
            $t->string('status')->default('pending');
            $t->timestamps();
        });
        Schema::create('votes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $t->foreignId('player_id')->constrained()->cascadeOnDelete();
            $t->string('voter');
            $t->unique(['tournament_id', 'voter']);
        });
        Schema::table('coach_notifications', function (Blueprint $t) {
            $t->string('event_key')->nullable();
            $t->unique(['team_id', 'event_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('votes');
        Schema::dropIfExists('registrations');
        Schema::table('coach_notifications', function (Blueprint $t) {
            $t->dropUnique(['team_id', 'event_key']);
            $t->dropColumn('event_key');
        });
    }
};
