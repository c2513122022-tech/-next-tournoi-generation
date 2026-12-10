<?php

namespace App\Http\Controllers\Coach;

use App\Events\TournamentUpdated;
use App\Models\Tournament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class RosterController
{
    public function login(Request $request)
    {
        $request->validate(['code' => 'required|string|max:100']);
        $team = DB::table('teams')->where('access_code', hash('sha256', $request->string('code')->trim()))->first();
        if (! $team) {
            throw ValidationException::withMessages(['code' => 'Code invalide.']);
        }
        Auth::logout();
        $request->session()->regenerate();
        $request->session()->put('coach_team', $team->id);

        return redirect('/coach/effectif');
    }

    private function team(Request $request, int $id)
    {
        $team = DB::table('teams')->where('id', $id)->firstOrFail();
        if ($request->user() || $request->session()->get('coach_team') !== $id) {
            Gate::authorize('manage', Tournament::findOrFail($team->tournament_id));
        }

        return $team;
    }

    public function show(Request $request, ?int $team = null)
    {
        $id = $team ?? $request->session()->get('coach_team');
        if (! $id) {
            return redirect('/coach');
        }
        $record = $this->team($request, $id);

        $tournament = Tournament::findOrFail($record->tournament_id);
        $games = DB::table('games')->where('tournament_id', $tournament->id)->where(fn ($q) => $q->where('home_team_id', $id)->orWhere('away_team_id', $id))->orderBy('starts_at')->get();
        $rankings = (new \App\Services\Ranking)->tables($tournament);
        return Inertia::render('Coach/Roster', ['team' => ['id' => $id, 'name' => $record->name, 'club' => $record->club, 'manager' => $record->manager, 'email' => $record->email, 'phone' => $record->phone, 'city' => $record->city], 'players' => DB::table('players')->where('team_id', $id)->orderBy('last_name')->get(),
            'tournament' => $tournament->only('name', 'slug'), 'games' => $games, 'teams' => DB::table('teams')->where('tournament_id', $tournament->id)->get(['id','name']), 'ranking' => $rankings[$record->group_id] ?? [], 'notifications' => DB::table('coach_notifications')->where('team_id', $id)->latest('id')->limit(100)->get(['id', 'message', 'created_at'])]);
    }

    public function details(Request $request, int $team)
    {
        $this->team($request, $team);
        $data = $request->validate(['club' => 'nullable|string|max:150', 'manager' => 'nullable|string|max:150', 'email' => 'nullable|email|max:254', 'phone' => 'nullable|string|max:40', 'city' => 'nullable|string|max:150']);
        DB::table('teams')->where('id', $team)->update($data);

        return back();
    }

    public function save(Request $request, int $team, ?int $player = null)
    {
        $record = $this->team($request, $team);
        $data = $request->validate(['first_name' => 'required|string|max:100', 'last_name' => 'required|string|max:100', 'number' => 'nullable|integer|between:0,999', 'position' => 'nullable|in:Gardien,Défenseur,Milieu,Attaquant,Joueur', 'birth_date' => 'nullable|date|before_or_equal:today', 'license' => 'nullable|string|max:100']);
        $players = DB::table('players')->where('team_id', $team);
        if ($player === null) {
            $players->insert($data + ['team_id' => $team]);
        } else {
            $players->where('id', $player)->firstOrFail();
            $players->update($data);
        }

        event(new TournamentUpdated(Tournament::findOrFail($record->tournament_id)->slug));

        return back();
    }

    public function remove(Request $request, int $team, int $player)
    {
        $record = $this->team($request, $team);
        abort_unless(DB::table('players')->where(['team_id' => $team, 'id' => $player])->delete(), 404);

        event(new TournamentUpdated(Tournament::findOrFail($record->tournament_id)->slug));

        return back();
    }
}
