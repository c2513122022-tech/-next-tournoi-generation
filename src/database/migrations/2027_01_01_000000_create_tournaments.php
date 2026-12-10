<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('organizer');
        });
        Schema::create('tournaments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('slug')->unique();
            $table->string('name');
            $table->string('location');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            foreach (['team_count', 'group_count', 'fields_count', 'match_minutes', 'break_minutes', 'win_points', 'draw_points', 'loss_points'] as $setting) {
                $table->unsignedSmallInteger($setting);
            }
            $table->text('rules')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tournaments');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('role'));
    }
};
