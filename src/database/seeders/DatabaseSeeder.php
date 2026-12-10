<?php

namespace Database\Seeders;

use App\Models\Tournament;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }
        $owner = User::firstOrCreate(['email' => 'demo@example.test'], ['name' => 'Organisation Démo', 'password' => Str::random(48)]);
        if (! Tournament::where('user_id', $owner->id)->exists()) {
            Tournament::factory()->create(['user_id' => $owner->id, 'name' => 'Tournoi de démonstration']);
        }
    }
}
