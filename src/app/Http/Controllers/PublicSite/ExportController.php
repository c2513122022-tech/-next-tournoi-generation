<?php

namespace App\Http\Controllers\PublicSite;

use App\Models\Tournament;
use App\Services\PublicQr;
use App\Services\TournamentPdf;

class ExportController
{
    public function qr(Tournament $tournament, PublicQr $qr)
    {

        return response($qr->svg($tournament), 200, ['Content-Type' => 'image/svg+xml', 'Content-Disposition' => 'attachment; filename="tournoi-public.svg"']);
    }

    public function pdf(Tournament $tournament, string $type, TournamentPdf $pdf)
    {
        return $pdf->download($tournament, $type);
    }
}
