<?php

namespace Tests\Unit;

use App\Services\GroupDraw;
use App\Services\Scheduling;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class GroupScheduleTest extends TestCase
{
    public function test_all_pairs_play_once_without_overlapping_fields_or_teams(): void
    {
        $pools = (new GroupDraw)->draw(range(1, 10), 3);
        self::assertSame([4, 3, 3], array_map('count', $pools));
        $games = (new Scheduling)->generate($pools, 3, new DateTimeImmutable('2027-06-01T10:00:00Z'), 12, 3);
        self::assertCount(12, $games);
        $seen = $occupied = [];
        foreach ($games as $game) {
            $teams = [$game['home_team_id'], $game['away_team_id']];
            sort($teams);
            self::assertContains($teams[0], $pools[$game['group_id']]);
            self::assertContains($teams[1], $pools[$game['group_id']]);
            $pair = implode('-', $teams);
            self::assertArrayNotHasKey($pair, $seen);
            $seen[$pair] = true;
            $start = $game['starts_at']->getTimestamp();
            self::assertSame(720, $game['ends_at']->getTimestamp() - $start);
            foreach (["field-{$game['field']}", ...$teams] as $resource) {
                self::assertGreaterThanOrEqual($occupied[$resource] ?? 0, $start);
                $occupied[$resource] = $start + 900;
            }
        }
    }
}
