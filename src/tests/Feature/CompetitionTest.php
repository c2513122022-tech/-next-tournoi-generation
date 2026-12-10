<?php

namespace Tests\Feature;

use App\Models\Tournament;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CompetitionTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_run_competition_and_public_exports_contain_no_coach_code(): void
    {
        $owner = User::factory()->create()->refresh();
        $this->actingAs($owner)->post('/tournois', ['name' => 'Coupe', 'location' => 'Lyon', 'starts_at' => '2027-06-05 10:00', 'ends_at' => '2027-06-05 18:00', 'team_count' => 4, 'group_count' => 2, 'fields_count' => 2, 'match_minutes' => 12, 'break_minutes' => 3, 'win_points' => 4, 'draw_points' => 2, 'loss_points' => 1])->assertSessionHasNoErrors();
        $t = Tournament::firstOrFail();
        $url = '/tournois/'.$t->id;
        foreach (['Bleus', 'Rouges', 'Verts', 'Blancs'] as $name) {
            $this->post($url.'/equipes', ['name' => $name, 'expected_cents' => 500, 'paid_cents' => 100])->assertSessionHas('coach_code');
        }
        $this->post($url.'/tirage')->assertSessionHasNoErrors();
        $this->assertDatabaseCount('games', 2);
        $games = DB::table('games')->orderBy('id')->get();
        $other = User::factory()->create()->refresh();
        $this->actingAs($other)->post($url.'/matchs/'.$games[0]->id.'/score', ['home_score' => 1, 'away_score' => 0])->assertForbidden();
        $this->actingAs($owner);
        foreach ($games as $g) {
            $this->post($url.'/matchs/'.$g->id.'/score', ['home_score' => 2, 'away_score' => 1])->assertSessionHasNoErrors();
        }
        $this->post($url.'/phases-finales')->assertSessionHasNoErrors();
        foreach (DB::table('games')->where('phase', 'playoff')->get() as $g) {
            $this->post($url.'/matchs/'.$g->id.'/score', ['home_score' => 1, 'away_score' => 0])->assertSessionHasNoErrors();
        }
        $this->assertDatabaseHas('games', ['phase' => 'playoff', 'round' => 2]);
        $this->assertDatabaseCount('score_history', 4);
        $public = '/public/'.$t->slug;
        $this->get($public)->assertOk()->assertDontSee('access_code');
        $this->get($public.'/qr')->assertOk()->assertHeader('content-type', 'image/svg+xml')->assertSee('<svg', false);
        $this->get($public.'/resultats.pdf')->assertOk()->assertHeader('content-type','application/pdf');
    }
}
