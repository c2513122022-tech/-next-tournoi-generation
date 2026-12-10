<?php

namespace App\Services;

use App\Models\Tournament;
use Illuminate\Support\Facades\DB;

class Ranking
{
    public function tables(Tournament $tournament): array
    {
        $rows = [];
        foreach (DB::table('teams')->where('tournament_id', $tournament->id)->whereNotNull('group_id')->get() as $team) {
            $rows[$team->id] = ['id' => $team->id, 'name' => $team->name, 'group_id' => $team->group_id, 'points' => 0, 'played' => 0, 'goals' => 0, 'difference' => 0];
        }
        foreach (DB::table('games')->where(['tournament_id' => $tournament->id, 'phase' => 'group', 'played' => true])->get() as $game) {
            foreach ([[$game->home_team_id, $game->home_score, $game->away_score], [$game->away_team_id, $game->away_score, $game->home_score]] as [$id,$scored,$against]) {
                $rows[$id]['played']++;
                $rows[$id]['goals'] += $scored;
                $rows[$id]['difference'] += $scored - $against;
                $rows[$id]['points'] += $scored > $against ? $tournament->win_points : ($scored === $against ? $tournament->draw_points : $tournament->loss_points);
            }
        }
        $groups = [];
        foreach ($rows as $row) {
            $groups[$row['group_id']][] = $row;
        }
        foreach ($groups as &$group) {
            usort($group, fn ($a, $b) => [$b['points'], $b['difference'], $b['goals'], $a['id']] <=> [$a['points'], $a['difference'], $a['goals'], $b['id']]);
        }

        return $groups;
    }
}
