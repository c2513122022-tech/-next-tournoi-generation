<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{TournamentController,CoachController};
Route::view("/connexion","auth")->name("login");
Route::post("/connexion",[\App\Http\Controllers\AccountController::class,"login"])->middleware("throttle:10,1");
Route::post("/inscription",[\App\Http\Controllers\AccountController::class,"register"])->middleware("throttle:5,1");
Route::post("/deconnexion",[\App\Http\Controllers\AccountController::class,"logout"])->middleware("auth");
Route::get("/public/{tournament:slug}",[TournamentController::class,"publicPage"])->name("public.show");
Route::middleware(["auth",\App\Http\Middleware\OwnTournament::class])->group(function(){
Route::get('/',[TournamentController::class,'index'])->name('tournaments.index');
Route::get('/tournois/creer',[TournamentController::class,'create'])->name('tournaments.create');
Route::post('/tournois',[TournamentController::class,'store'])->name('tournaments.store');
Route::get('/tournois/{tournament}',[TournamentController::class,'show'])->name('tournaments.show');
Route::post('/tournois/{tournament}/equipes',[TournamentController::class,'addTeam'])->name('teams.store');
Route::delete('/tournois/{tournament}/equipes/{team}',[TournamentController::class,'removeTeam'])->name('teams.destroy');
Route::post('/tournois/{tournament}/tirage',[TournamentController::class,'draw'])->name('tournaments.draw');
Route::post('/tournois/{tournament}/calendrier',[TournamentController::class,'generateSchedule'])->name('tournaments.generateSchedule');
Route::get('/tournois/{tournament}/calendrier',[TournamentController::class,'schedule'])->name('tournaments.schedule');
Route::post('/tournois/{tournament}/matchs/{game}/score',[TournamentController::class,'score'])->name('games.score');
Route::get('/tournois/{tournament}/classement',[TournamentController::class,'standings'])->name('tournaments.standings');
Route::post('/tournois/{tournament}/playoffs',[TournamentController::class,'playoffs'])->name('tournaments.playoffs');
Route::post('/tournois/{tournament}/retard',[TournamentController::class,'delay'])->name('tournaments.delay');
Route::post('/tournois/{tournament}/matchs/{game}/report',[TournamentController::class,'reschedule'])->name('games.reschedule');
Route::post('/tournois/{tournament}/matchs/{game}/forfait',[TournamentController::class,'forfeit'])->name('games.forfeit');
});
Route::get('/equipe/{team:access_code}',[CoachController::class,'show'])->name('coach.show');
Route::post('/equipe/{team:access_code}/joueurs',[CoachController::class,'store'])->name('coach.players.store');
Route::delete('/equipe/{team:access_code}/joueurs/{player}',[CoachController::class,'destroy'])->name('coach.players.destroy');
