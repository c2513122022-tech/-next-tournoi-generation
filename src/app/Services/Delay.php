<?php

namespace App\Services;

use App\Events\TournamentUpdated;
use App\Models\Tournament;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Delay
{
    public function proposal(Tournament $t, array $input): array
    {
        $field = (int) $input['field'];
        $from = Carbon::parse($input['from']);
        $until = $from->copy()->addMinutes((int) $input['minutes']);
        $games = DB::table('games')->where('tournament_id', $t->id)->orderBy('starts_at')->orderBy('id')->get();
        $busy = [];
        $pending = [];
        foreach ($games as $g) {
            $overlaps = Carbon::parse($g->ends_at)->gt($from) && Carbon::parse($g->starts_at)->lt($until);
            $affected = match ($input['kind']) {
                'report' => $g->id == ($input['game_id'] ?? 0),
                'indisponible' => (int) $g->field === $field && $overlaps,
                default => (int) $g->field === $field && Carbon::parse($g->starts_at)->gte($from),
            };
            if ($affected && ! $g->played) {
                $pending[] = $g;
            } else {
                $busy[] = $g;
            }
        }
        $changes = [];
        foreach ($pending as $g) {
            $start = Carbon::parse($g->starts_at);
            if ($input['kind'] === 'retard') {
                $start->addMinutes((int) $input['minutes']);
            }
            if ($input['kind'] === 'report') {
                $start = $from->copy()->addMinutes((int) $input['minutes']);
            }
            while (true) {
                $end = $start->copy()->addMinutes($t->match_minutes);
                if ($end->gt(Carbon::parse($t->ends_at)) || $start->lt(Carbon::parse($t->starts_at))) {
                    throw ValidationException::withMessages(['delay' => 'Aucun créneau disponible dans les horaires du tournoi.']);
                }
                for ($candidate = 1; $candidate <= $t->fields_count; $candidate++) {
                    if ($input['kind'] === 'report' && $candidate !== $field) {
                        continue;
                    }
                    if ($input['kind'] === 'retard' && $candidate !== (int) $g->field) {
                        continue;
                    }
                    if ($input['kind'] === 'indisponible' && $candidate === $field && $start->lt($until) && $end->gt($from)) {
                        continue;
                    }
                    foreach ($busy as $b) {
                        if ($start->lt(Carbon::parse($b->ends_at)->addMinutes($t->break_minutes)) && $end->copy()->addMinutes($t->break_minutes)->gt(Carbon::parse($b->starts_at)) &&
                            ($candidate === (int) $b->field || array_intersect([$g->home_team_id, $g->away_team_id], [$b->home_team_id, $b->away_team_id]))) {
                            continue 2;
                        }
                    }
                    break 2;
                }
                $start->addMinute();
            }
            $g->field = $candidate;
            $g->starts_at = $start->toDateTimeString();
            $g->ends_at = $end->toDateTimeString();
            $busy[] = $g;
            $changes[] = ['id' => $g->id, 'field' => $candidate, 'starts_at' => $g->starts_at, 'ends_at' => $g->ends_at];
        }
        if (! $changes) {
            throw ValidationException::withMessages(['delay' => 'Aucune rencontre à déplacer.']);
        }

        return $changes;
    }

    public function apply(Tournament $t, array $draft): void
    {
        DB::transaction(function () use ($t, $draft) {
            Tournament::whereKey($t->id)->lockForUpdate()->firstOrFail();
            $changes = $this->proposal($t, $draft['input']);
            if ($changes !== $draft['changes']) {
                throw ValidationException::withMessages(['delay' => 'Le calendrier a évolué. Recalculez la proposition.']);
            }
            foreach ($changes as $change) {
                $query = DB::table('games')->where(['tournament_id' => $t->id, 'id' => $change['id'], 'played' => false]);
                $g = $query->firstOrFail();
                unset($change['id']);
                $query->update($change);
                $names = DB::table('teams')->whereIn('id', [$g->home_team_id, $g->away_team_id])->pluck('name', 'id');
                $message = $names[$g->home_team_id].' – '.$names[$g->away_team_id].' : '.$draft['input']['kind'].' ; ancien horaire '.$g->starts_at.' (terrain '.$g->field.'), nouvel horaire '.$change['starts_at'].' (terrain '.$change['field'].').';
                foreach ([$g->home_team_id, $g->away_team_id] as $team) {
                    (new Notifications)->send($team, $g->id.$message, $message);
                }
            }
            event(new TournamentUpdated($t->slug));
        });
    }
}
