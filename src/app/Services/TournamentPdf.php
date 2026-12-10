<?php

namespace App\Services;

use App\Models\Tournament;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

class TournamentPdf
{
    public function download(Tournament $tournament, string $type)
    {
        $teams = DB::table('teams')->where('tournament_id', $tournament->id)->pluck('name', 'id');
        $games = DB::table('games')->where('tournament_id', $tournament->id)->when($type === 'resultats', fn ($q) => $q->where('played', true))->orderBy('starts_at')->orderBy('field')->get();

        return Pdf::loadView('export', compact('tournament', 'teams', 'games', 'type'))->download($type.'.pdf');
    }
}
