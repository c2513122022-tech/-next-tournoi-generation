<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class TournamentFactory extends Factory
{
    public function definition(): array
    {
        $day = now()->addWeek()->startOfDay();

        return ['user_id' => User::factory(), 'slug' => (string) Str::uuid(), 'name' => 'Coupe '.fake()->city(), 'location' => fake()->city(), 'starts_at' => $day->copy()->setHour(9), 'ends_at' => $day->copy()->setHour(18), 'team_count' => 8, 'group_count' => 2, 'fields_count' => 2, 'match_minutes' => 15, 'break_minutes' => 5, 'win_points' => 4, 'draw_points' => 2, 'loss_points' => 1];
    }
}
