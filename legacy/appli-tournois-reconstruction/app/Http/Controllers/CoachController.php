<?php
namespace App\Http\Controllers;
use App\Models\{Team,Player};use Illuminate\Http\Request;
class CoachController extends Controller {public function show(Team $team){return view('teams.players',['team'=>$team->load('players')]);}public function store(Request $r,Team $team){$d=$r->validate(['first_name'=>'required|string|max:80','last_name'=>'required|string|max:80','number'=>'nullable|integer|min:0|max:999','position'=>'nullable|string|max:80']);$team->players()->create($d);return back();}public function destroy(Team $team,Player $player){abort_unless($player->team_id===$team->id,404);$player->delete();return back();}}
