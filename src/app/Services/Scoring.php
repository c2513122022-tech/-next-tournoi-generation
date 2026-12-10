<?php

namespace App\Services;

use App\Events\TournamentUpdated;
use App\Models\Tournament;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Scoring
{
    public function record(Tournament $tournament, int $gameId, int $home, int $away, int $organizer): void
    {
        DB::transaction(function () use ($tournament, $gameId, $home, $away, $organizer) {
            Tournament::whereKey($tournament->id)->lockForUpdate()->firstOrFail();
            $query = DB::table('games')->where(['tournament_id' => $tournament->id, 'id' => $gameId]);
            $game = $query->firstOrFail();
            if ($game->phase === 'playoff' && $game->final_format !== 'league' && $game->final_legs !== 'double' && $home === $away) {
                throw ValidationException::withMessages(['score' => 'Un vainqueur est requis.']);
            }
            $later = DB::table('games')->where('tournament_id', $tournament->id)->where('phase', 'playoff');
            if ($game->phase === 'playoff') {
                $later->where('final_track', $game->final_track)->where('round', '>', $game->round); 
            }
            if ($later->exists()) {
                throw ValidationException::withMessages(['score' => 'Le tour suivant est déjà constitué.']);
            }
            foreach ([[$game->home_team_id, $home], [$game->away_team_id, $away]] as [$team,$score]) {
                if (DB::table('game_goals')->where(['game_id' => $gameId, 'team_id' => $team])->count() > $score) {
                    throw ValidationException::withMessages(['score' => 'Retirez les buts attribués en trop avant de corriger le score.']);
                }
            }
            $scores = ['home_score' => $home, 'away_score' => $away];
            $query->update($scores + ['played' => true]);
            DB::table('score_history')->insert($scores + ['game_id' => $gameId, 'user_id' => $organizer, 'created_at' => now()]);
            (new Playoff)->afterScore($tournament, $game);
            event(new TournamentUpdated($tournament->slug));
        });
    }
}
