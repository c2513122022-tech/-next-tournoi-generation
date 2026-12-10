<?php

namespace App\Services;

use DateTimeImmutable;
use InvalidArgumentException;

final class Scheduling
{
    /** @param array<int,list<int>> $groups */
    public function generate(array $groups, int $fields, DateTimeImmutable $start, int $minutes, int $pause): array
    {
        if ($fields < 1 || $minutes < 1 || $pause < 0) {
            throw new InvalidArgumentException('Paramètres de calendrier invalides.');
        }

        $pending = [];
        foreach ($groups as $group => $teams) {
            foreach ($teams as $index => $home) {
                foreach (array_slice($teams, $index + 1) as $away) {
                    $pending[] = ['group_id' => $group, 'home_team_id' => $home, 'away_team_id' => $away];
                }
            }
        }

        $games = [];
        while ($pending) {
            $field = 1;
            $busy = [];
            foreach ($pending as $index => $pair) {
                if (isset($busy[$pair['home_team_id']]) || isset($busy[$pair['away_team_id']])) {
                    continue;
                }
                $busy[$pair['home_team_id']] = $busy[$pair['away_team_id']] = true;
                $games[] = $pair + [
                    'field' => $field,
                    'starts_at' => $start,
                    'ends_at' => $start->modify("+$minutes minutes"),
                ];
                unset($pending[$index]);
                if (++$field > $fields) {
                    break;
                }
            }
            $start = $start->modify('+'.($minutes + $pause).' minutes');
        }

        return $games;
    }
}
