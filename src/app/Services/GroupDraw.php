<?php

namespace App\Services;

use InvalidArgumentException;
use Random\Randomizer;

final class GroupDraw
{
    /** @param list<int> $teams @return list<list<int>> */
    public function draw(array $teams, int $groups): array
    {
        if ($groups < 1 || count($teams) < 2 * $groups || count(array_unique($teams)) !== count($teams)) {
            throw new InvalidArgumentException('Chaque poule doit accueillir au moins deux équipes distinctes.');
        }

        $pools = array_fill(0, $groups, []);
        foreach ((new Randomizer)->shuffleArray($teams) as $index => $team) {
            $pools[$index % $groups][] = $team;
        }

        return $pools;
    }
}
