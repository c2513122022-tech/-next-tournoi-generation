<?php

namespace App\Http\Controllers\Organizer;

use App\Events\TournamentUpdated;
use App\Models\Tournament;
use App\Services\Finance;
use App\Services\GroupDraw;
use App\Services\Scheduling;
use DateTimeImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class CompetitionController
{
    public function show(Tournament $tournament)
    {
        $teams = DB::table('teams')->where('tournament_id', $tournament->id)->orderBy('name')->get()->each(fn ($team) => $team->players = DB::table('players')->where('team_id', $team->id)->orderBy('last_name')->get());

        return Inertia::render('Organizer/Competition', [
            'tournament' => $tournament, 'teams' => $teams->each(function ($team) {
                unset($team->access_code);
                foreach ((new Finance)->balance($team->expected_cents, $team->paid_cents) as $key => $value) {
                    $team->$key = $value;
                }
            }), 'code' => session('coach_code'),
            'goals' => DB::table('game_goals')->join('games', 'games.id', '=', 'game_goals.game_id')->leftJoin('players', 'players.id', '=', 'game_goals.player_id')->where('games.tournament_id', $tournament->id)->get(['game_goals.id', 'game_goals.game_id', 'game_goals.minute', 'players.first_name', 'players.last_name']),
            'history' => DB::table('score_history')->join('games', 'games.id', '=', 'score_history.game_id')->where('games.tournament_id', $tournament->id)->orderByDesc('score_history.id')->get(['score_history.*']),
            'plan' => session('plan.'.$tournament->id.'.changes', []),
            'registrations' => DB::table('registrations')->where('tournament_id', $tournament->id)->latest('id')->get(),
            'games' => DB::table('games')->where('tournament_id', $tournament->id)->orderBy('starts_at')->orderBy('field')->get(),
        ]);
    }

    public function team(Request $request, Tournament $tournament, ?int $team = null)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150', 'club' => 'nullable|string|max:150', 'manager' => 'nullable|string|max:150',
            'email' => 'nullable|email|max:254', 'phone' => 'nullable|string|max:40', 'city' => 'nullable|string|max:150', 'notes' => 'nullable|string|max:5000',
            'expected_cents' => 'required|integer|between:0,100000000', 'paid_cents' => 'required|integer|between:0,100000000',
            'payment_method' => 'nullable|string|max:80', 'payment_notes' => 'nullable|string|max:5000',
        ]);

        return DB::transaction(function () use ($tournament, $team, $data) {
            Tournament::whereKey($tournament->id)->lockForUpdate()->firstOrFail();
            $teams = DB::table('teams')->where('tournament_id', $tournament->id);
            if ($team) {
                $teams->where('id', $team)->firstOrFail();
                $teams->update($data);
            } else {
                if ($teams->count() >= $tournament->team_count) {
                    throw ValidationException::withMessages(['name' => 'Capacité atteinte.']);
                }
                $code = Str::random(32);
                $teams->insert($data + ['tournament_id' => $tournament->id, 'access_code' => hash('sha256', $code)]);
                event(new TournamentUpdated($tournament->slug));

                return back()->with('coach_code', $code);
            }

            return back();
        });
    }

    public function draw(Tournament $tournament, GroupDraw $draw, Scheduling $schedule)
    {
        DB::transaction(function () use ($tournament, $draw, $schedule) {
            $tournament = Tournament::whereKey($tournament->id)->lockForUpdate()->firstOrFail();
            $teams = DB::table('teams')->where('tournament_id', $tournament->id);
            $games = DB::table('games')->where('tournament_id', $tournament->id);
            if ($teams->count() !== $tournament->team_count || (clone $games)->where('played', true)->exists()) {
                throw ValidationException::withMessages(['draw' => 'Effectif incomplet ou résultats déjà enregistrés.']);
            }
            $games->delete();
            DB::table('groups')->where('tournament_id', $tournament->id)->delete();
            $groups = [];
            foreach ($draw->draw($teams->pluck('id')->all(), $tournament->group_count) as $index => $ids) {
                $id = DB::table('groups')->insertGetId(['name' => 'Poule '.($index + 1), 'tournament_id' => $tournament->id]);
                (clone $teams)->whereIn('id', $ids)->update(['group_id' => $id]);
                $groups[$id] = $ids;
            }
            foreach ($schedule->generate($groups, $tournament->fields_count, new DateTimeImmutable($tournament->starts_at), $tournament->match_minutes, $tournament->break_minutes) as $game) {
                if ($game['ends_at'] > new DateTimeImmutable($tournament->ends_at)) {
                    throw ValidationException::withMessages(['draw' => 'Plage horaire trop courte.']);
                }
                $games->insert($game + ['tournament_id' => $tournament->id]);
            }
            event(new TournamentUpdated($tournament->slug));
        });

        return back();
    }
}
