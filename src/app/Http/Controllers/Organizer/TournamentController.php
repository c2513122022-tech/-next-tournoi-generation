<?php

namespace App\Http\Controllers\Organizer;

use App\Events\TournamentUpdated;
use App\Http\Requests\TournamentRequest;
use App\Models\Tournament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class TournamentController
{
    public function index(Request $request)
    {
        if ($request->user()->role === 'super_admin') {
            return redirect('/admin');
        }
        Gate::authorize('create', Tournament::class);

        return Inertia::render('Organizer/Tournaments', ['tournaments' => Tournament::where('user_id', $request->user()->id)->orderBy('starts_at')->get()]);
    }

    public function store(TournamentRequest $request)
    {
        $tournament = new Tournament($request->validated());
        $tournament->user_id = $request->user()->id;
        $tournament->slug = (string) Str::uuid();
        $tournament->save();

        return to_route('dashboard');
    }

    public function update(TournamentRequest $request, Tournament $tournament)
    {
        DB::transaction(function () use ($tournament, $request) {
            $locked = Tournament::whereKey($tournament->id)->lockForUpdate()->firstOrFail();
            $locked->fill($request->validated());
            if ($locked->team_count < DB::table('teams')->where('tournament_id', $locked->id)->count()) {
                throw ValidationException::withMessages(['team_count' => 'Le nombre prévu doit couvrir les équipes déjà inscrites.']);
            }
            $games = DB::table('games')->where('tournament_id', $locked->id);
            if ($games->exists() && $locked->isDirty(['team_count', 'group_count', 'match_minutes', 'break_minutes', 'fields_count'])) {
                throw ValidationException::withMessages(['group_count' => 'La structure est déjà utilisée par le calendrier.']);
            }
            if ((clone $games)->where('starts_at', '<', $locked->starts_at)->exists() || (clone $games)->where('ends_at', '>', $locked->ends_at)->exists()) {
                throw ValidationException::withMessages(['ends_at' => 'Des rencontres se trouvent hors des nouvelles dates.']);
            }
            if ((clone $games)->where('phase', 'playoff')->exists() && $locked->isDirty(['win_points', 'draw_points', 'loss_points'])) {
                throw ValidationException::withMessages(['win_points' => 'Le tableau final a déjà utilisé ce barème.']);
            }
            $locked->save();
            event(new TournamentUpdated($locked->slug));
        });

        return to_route('dashboard');
    }

    public function destroy(Tournament $tournament)
    {
        Gate::authorize('manage', $tournament);
        $tournament->delete();

        return to_route('dashboard');
    }
}
