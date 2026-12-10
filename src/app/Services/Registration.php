<?php

namespace App\Services;

use App\Models\Tournament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Registration
{
    public function decide(Tournament $tournament, int $id, bool $accept): ?string
    {
        return DB::transaction(function () use ($tournament, $id, $accept) {
            Tournament::whereKey($tournament->id)->lockForUpdate()->firstOrFail();
            $query = DB::table('registrations')->where(['tournament_id' => $tournament->id, 'id' => $id, 'status' => 'pending']);
            $registration = $query->firstOrFail();
            $code = null;
            if ($accept) {
                if (DB::table('teams')->where('tournament_id', $tournament->id)->count() >= $tournament->team_count) {
                    throw ValidationException::withMessages(['registration' => 'Capacité atteinte.']);
                }
                $code = Str::random(32);
                DB::table('teams')->insert(['tournament_id' => $tournament->id, 'name' => $registration->name, 'email' => $registration->email, 'access_code' => hash('sha256', $code)]);
            }
            $query->update(['status' => $accept ? 'accepted' : 'refused', 'updated_at' => now()]);

            return $code;
        });
    }
}
