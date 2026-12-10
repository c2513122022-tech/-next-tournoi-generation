<?php

use App\Events\TournamentUpdated;
use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Coach\RosterController;
use App\Http\Controllers\Organizer\CompetitionController;
use App\Http\Controllers\Organizer\TournamentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicSite\ExportController;
use App\Models\Tournament;
use App\Services\Delay;
use App\Services\Notifications;
use App\Services\Playoff;
use App\Services\Ranking;
use App\Services\Registration;
use App\Services\Scoring;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

Route::get('/', function (Request $request) {
    $q = trim((string) $request->query('q', ''));
    $tournaments = Tournament::query()->when($q !== '', fn ($query) => $query->where(fn ($query) => $query->whereLike('name', '%'.$q.'%')->orWhereLike('location', '%'.$q.'%')))
        ->orderBy('starts_at')->get(['slug', 'name', 'location', 'starts_at']);

    return Inertia::render('Public/Directory', compact('tournaments', 'q'));
})->name('directory');

Route::middleware('auth')->controller(TournamentController::class)->group(function () {
    Route::get('/dashboard', 'index')->name('dashboard');
    Route::post('/tournois', 'store');
    Route::put('/tournois/{tournament}', 'update');
    Route::delete('/tournois/{tournament}', 'destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

Route::middleware(['auth', 'can:manage,tournament'])->prefix('tournois/{tournament}')->controller(CompetitionController::class)->group(function () {
    Route::get('/', 'show');
    Route::post('/equipes', 'team');
    Route::put('/equipes/{team}', 'team')->whereNumber('team');
    Route::post('/tirage', 'draw');
});

Route::post('/tournois/{tournament}/matchs/{game}/score', function (Request $request, Tournament $tournament, int $game, Scoring $scoring) {
    $data = $request->validate(['home_score' => 'required|integer|between:0,999', 'away_score' => 'required|integer|between:0,999']);
    $scoring->record($tournament, $game, $data['home_score'], $data['away_score'], $request->user()->id);

    return back();
})->middleware(['auth', 'can:manage,tournament']);

Route::get('/public/{tournament:slug}', function (Tournament $tournament, Ranking $ranking) {
    return Inertia::render('Public/Tournament', [
        'tournament' => $tournament->only('name', 'location', 'slug', 'rules'),
        'teams' => DB::table('teams')->where('tournament_id', $tournament->id)->orderBy('name')->get(['id', 'name']),
        'groups' => DB::table('groups')->where('tournament_id', $tournament->id)->orderBy('id')->get(['id', 'name']),
        'games' => DB::table('games')->where('tournament_id', $tournament->id)->orderBy('starts_at')->orderBy('field')->get(['id', 'field', 'phase', 'round', 'final_track', 'final_format', 'final_legs', 'forfeit_side', 'starts_at', 'home_team_id', 'away_team_id', 'home_score', 'away_score']),
        'notice' => session('notice'),
        'players' => DB::table('players')->join('teams', 'teams.id', '=', 'players.team_id')->where('teams.tournament_id', $tournament->id)->get(['players.id', 'players.first_name', 'players.last_name', 'players.number', 'teams.name as team']),
        'scorers' => DB::table('game_goals')->join('players', 'players.id', '=', 'game_goals.player_id')->join('teams', 'teams.id', '=', 'players.team_id')->where('teams.tournament_id', $tournament->id)->groupBy('players.id', 'players.first_name', 'teams.name')->selectRaw('players.id, players.first_name, teams.name as team, count(*) as goals')->orderByDesc('goals')->get(),
        'votes' => DB::table('votes')->join('players', 'players.id', '=', 'votes.player_id')->join('teams', 'teams.id', '=', 'players.team_id')->where('votes.tournament_id', $tournament->id)->groupBy('players.id', 'players.first_name', 'teams.name')->selectRaw('players.id, players.first_name, teams.name as team, count(*) as total')->orderByDesc('total')->orderBy('players.id')->get(),
        'rankings' => $ranking->tables($tournament),
    ]);
})->name('public.tournament');

Route::get('/public/{tournament:slug}/qr', [ExportController::class, 'qr']);
Route::get('/public/{tournament:slug}/{type}.pdf', [ExportController::class, 'pdf'])->whereIn('type', ['calendrier', 'resultats']);
Route::post('/tournois/{tournament}/phases-finales', function (Request $request, Tournament $tournament, Playoff $playoff) {
    $data = $request->validate(['qualified' => 'required|integer|min:1|max:128','format'=>'required|in:knockout,league','legs'=>'required|in:single,double','crossing'=>'required|in:ranking,random,manual','nonqualified'=>'required|in:exit,consolation,ranking','bronze'=>'boolean','manual'=>'array','manual.*'=>'integer']);
    $playoff->start($tournament, $data['qualified'], $data);

    return back();
})->middleware(['auth', 'can:manage,tournament']);

Route::get('/coach', fn () => Inertia::render('Coach/Login'));
Route::controller(RosterController::class)->group(function () {
    Route::post('/coach', 'login')->middleware('throttle:8,1');
    Route::get('/coach/effectif', 'show');
    Route::get('/equipes/{team}/effectif', 'show')->whereNumber('team');
    Route::post('/equipes/{team}/joueurs', 'save');
    Route::put('/equipes/{team}/joueurs/{player}', 'save');
    Route::delete('/equipes/{team}/joueurs/{player}', 'remove');
});
Route::post('/coach/sortir', function (Request $request) {
    $request->session()->forget('coach_team');
    $request->session()->regenerate();

    return redirect('/coach');
});

Route::post('/public/{tournament:slug}/inscription', function (Request $request, Tournament $tournament) {
    $data = $request->validate(['name' => 'required|string|max:150', 'email' => 'required|email|max:254']);
    DB::table('registrations')->insert($data + ['tournament_id' => $tournament->id, 'created_at' => now(), 'updated_at' => now()]);

    return back()->with('notice', 'Demande transmise à l’organisateur.');
})->middleware('throttle:5,10');
Route::post('/tournois/{tournament}/inscriptions/{id}', function (Request $request, Tournament $tournament, int $id, Registration $service) {
    $request->validate(['accept' => 'required|boolean']);

    return back()->with('coach_code', $service->decide($tournament, $id, $request->boolean('accept')));
})->middleware(['auth', 'can:manage,tournament']);
Route::post('/public/{tournament:slug}/vote', function (Request $request, Tournament $tournament) {
    $data = $request->validate(['player_id' => 'required|integer']);
    $player = DB::table('players')->join('teams', 'teams.id', '=', 'players.team_id')->where('teams.tournament_id', $tournament->id)->where('players.id', $data['player_id'])->firstOrFail();
    $voter = hash_hmac('sha256', $request->ip().'|'.$tournament->id, config('app.key'));
    $inserted = DB::table('votes')->insertOrIgnore($data + ['voter' => $voter, 'tournament_id' => $tournament->id]);

    if ($inserted) {
        event(new TournamentUpdated($tournament->slug));
    }

    return back()->with('notice', $inserted ? 'Vote enregistré.' : 'Un vote a déjà été enregistré depuis cette connexion.');
})->middleware('throttle:10,1');

Route::middleware(['auth', 'can:manage,tournament'])->prefix('tournois/{tournament}')->group(function () {
    Route::post('/imprevus', function (Request $request, Tournament $tournament, Delay $delay) {
        $data = $request->validate(['kind' => 'required|in:retard,indisponible,report', 'field' => 'required|integer|min:1|max:'.$tournament->fields_count, 'from' => 'required|date', 'minutes' => 'required|integer|between:1,720', 'game_id' => 'nullable|integer|required_if:kind,report']);
        $request->session()->put('plan.'.$tournament->id, ['input' => $data, 'changes' => $delay->proposal($tournament, $data)]);

        return back();
    });
    Route::post('/imprevus/valider', function (Request $request, Tournament $tournament, Delay $delay) {
        $key = 'plan.'.$tournament->id;
        $draft = $request->session()->get($key);
        abort_unless($draft, 422);
        $delay->apply($tournament, $draft);
        $request->session()->forget($key);

        return back();
    });
});

Route::middleware('auth')->controller(AccountController::class)->group(function () {
    Route::get('/admin', 'show');
    Route::patch('/admin/comptes/{user}', 'status');
});
Route::middleware(['auth', 'can:manage,tournament'])->prefix('tournois/{tournament}')->group(function () {
    Route::delete('/equipes/{team}', function (Tournament $tournament, int $team) {
        DB::transaction(function () use ($tournament, $team) {
            Tournament::whereKey($tournament->id)->lockForUpdate()->firstOrFail();
            if (DB::table('games')->where('tournament_id', $tournament->id)->exists()) {
                throw ValidationException::withMessages(['team' => 'Équipe engagée dans le calendrier.']);
            }
            abort_unless(DB::table('teams')->where(['id' => $team, 'tournament_id' => $tournament->id])->delete(), 404);
        });

        return back();
    });
    Route::post('/matchs/{game}/forfait', function (Request $request, Tournament $tournament, int $game, Scoring $scoring) {
        $data = $request->validate(['side' => 'required|in:home,away']);
        DB::transaction(function () use ($tournament, $game, $data, $request, $scoring) {
            Tournament::whereKey($tournament->id)->lockForUpdate()->firstOrFail();
            $q = DB::table('games')->where(['tournament_id' => $tournament->id, 'id' => $game, 'played' => false]);
            $g = $q->firstOrFail();
            $q->update(['forfeit_side' => $data['side']]);
            $scoring->record($tournament, $game, $data['side'] === 'home' ? 0 : 3, $data['side'] === 'away' ? 0 : 3, $request->user()->id);
            foreach ([$g->home_team_id, $g->away_team_id] as $team) {
                app(Notifications::class)->send($team, 'forfait'.$game, 'Rencontre terminée par forfait.');
            }
        });

        return back();
    });
    Route::post('/matchs/{game}/buteurs', function (Request $request, Tournament $tournament, int $game) {
        $data = $request->validate(['player_id' => 'required|integer', 'minute' => 'nullable|integer|between:0,180']);
        DB::transaction(function () use ($tournament, $game, $data) {
            $g = DB::table('games')->where(['tournament_id' => $tournament->id, 'id' => $game])->lockForUpdate()->firstOrFail();
            $p = DB::table('players')->where('id', $data['player_id'])->whereIn('team_id', [$g->home_team_id, $g->away_team_id])->firstOrFail();
            $goals = DB::table('game_goals')->where(['team_id' => $p->team_id, 'game_id' => $game]);
            if ($goals->count() >= ($p->team_id === $g->home_team_id ? $g->home_score : $g->away_score)) {
                throw ValidationException::withMessages(['goals' => 'Saisissez un score suffisant avant d’attribuer ce but.']);
            }
            $goals->insert($data + ['game_id' => $game, 'team_id' => $p->team_id]);
            event(new TournamentUpdated($tournament->slug));
        });

        return back();
    });
});
Route::patch('/equipes/{team}/coordonnees', [RosterController::class, 'details']);
Route::delete('/tournois/{tournament}/buts/{goal}', function (Tournament $tournament, int $goal) {
    $query = DB::table('game_goals')->where('id', $goal)->whereIn('game_id', DB::table('games')->where('tournament_id', $tournament->id)->select('id'));
    abort_unless($query->delete(), 404);
    event(new TournamentUpdated($tournament->slug));

    return back();
})->middleware(['auth', 'can:manage,tournament']);

Route::get('/essai', fn () => Inertia::render('Public/Trial'))->name('trial');
