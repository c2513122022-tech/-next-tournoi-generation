<?php

namespace App\Services;

use App\Models\Tournament;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class PublicQr
{
    public function svg(Tournament $tournament): string
    {
        return (new QRCode(new QROptions(['outputBase64' => false])))->render(route('public.tournament', $tournament->slug));
    }
}
