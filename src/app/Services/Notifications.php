<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class Notifications
{
    public function send(int $team, string $key, string $message): void
    {
        DB::table('coach_notifications')->insertOrIgnore(['team_id' => $team, 'event_key' => hash('sha256', $key), 'message' => $message, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function reminders(): void
    {
        $games = DB::table('games')->where('played', false)->whereBetween('starts_at', [now(), now()->addMinutes(30)])->get();
        foreach ($games as $g) {
            foreach ([$g->home_team_id, $g->away_team_id] as $team) {
                $this->send($team, "next:$g->id:$g->starts_at", "Prochain match à $g->starts_at, terrain $g->field.");
                if (! DB::table('players')->where('team_id', $team)->exists()) {
                    $this->send($team, "roster:$g->id", 'Effectif incomplet : aucun joueur inscrit pour le prochain match.');
                }
            }
        }
    }
}
