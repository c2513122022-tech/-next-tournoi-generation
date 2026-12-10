<?php

namespace Tests\Feature;

use App\Models\Tournament;
use App\Models\User;
use App\Services\Finance;
use App\Services\Notifications;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MatchOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_goal_corrections_forfeit_notifications_and_private_payment_status(): void
    {
        $owner = User::factory()->create()->refresh();
        $t = Tournament::factory()->create(['user_id' => $owner->id, 'team_count' => 4, 'group_count' => 2, 'starts_at' => now()->addMinutes(10), 'ends_at' => now()->addHours(8)]);
        $base = '/tournois/'.$t->id;
        $this->actingAs($owner);
        foreach (['A', 'B', 'C', 'D'] as $name) {
            $this->post($base.'/equipes', ['name' => $name, 'expected_cents' => 500, 'paid_cents' => 100])->assertSessionHasNoErrors();
        }
        $this->post($base.'/tirage')->assertSessionHasNoErrors();
        $games = DB::table('games')->orderBy('id')->get();
        $g = $games[0];
        $this->post('/equipes/'.$g->home_team_id.'/joueurs', ['first_name' => 'Léa', 'last_name' => 'Privé'])->assertSessionHasNoErrors();
        app(Notifications::class)->reminders();
        app(Notifications::class)->reminders();
        $this->assertDatabaseCount('coach_notifications', 7);
        $url = $base.'/matchs/'.$g->id;
        $this->post($url.'/score', ['home_score' => 1, 'away_score' => 0])->assertSessionHasNoErrors();
        $player = DB::table('players')->value('id');
        $this->post($url.'/buteurs', ['player_id' => $player, 'minute' => 5])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('game_goals', 1);
        $this->post($url.'/score', ['home_score' => 0, 'away_score' => 0])->assertSessionHasErrors('score');
        $this->delete($base.'/buts/'.DB::table('game_goals')->value('id'))->assertSessionHasNoErrors();
        $this->post($url.'/score', ['home_score' => 0, 'away_score' => 0])->assertSessionHasNoErrors();
        $this->post($base.'/matchs/'.$games[1]->id.'/forfait', ['side' => 'home'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('games', ['id' => $games[1]->id, 'forfeit_side' => 'home', 'away_score' => 3, 'played' => true]);
        $this->assertDatabaseCount('score_history', 3);
        foreach ([[0, 0, 'Gratuit', 0], [500, 0, 'En attente', 500], [500, 100, 'Partiel', 400], [500, 500, 'Payé', 0]] as [$expected,$paid,$status,$remaining]) {
            self::assertSame(['remaining_cents' => $remaining, 'payment_status' => $status], app(Finance::class)->balance($expected, $paid));
        }
    }
}
