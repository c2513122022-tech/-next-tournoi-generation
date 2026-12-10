<?php

namespace Tests\Feature;

use App\Models\Tournament;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ParticipationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_coach_isolation_vote_and_confirmed_schedule_change(): void
    {
        $owner = User::factory()->create()->refresh();
        $t = Tournament::forceCreate(['user_id' => $owner->id, 'slug' => fake()->uuid(), 'name' => 'Coupe', 'location' => 'Salle', 'starts_at' => '2027-06-05 10:00', 'ends_at' => '2027-06-05 18:00', 'team_count' => 2, 'group_count' => 1, 'fields_count' => 2, 'match_minutes' => 12, 'break_minutes' => 3, 'win_points' => 4, 'draw_points' => 2, 'loss_points' => 1]);
        $public = '/public/'.$t->slug;
        $base = '/tournois/'.$t->id;
        $this->post($public.'/inscription', ['name' => 'Bleus', 'email' => 'coach@example.org'])->assertSessionHasNoErrors();
        $this->actingAs($owner)->post($base.'/inscriptions/'.DB::table('registrations')->value('id'), ['accept' => true])->assertSessionHas('coach_code');
        $code = session('coach_code');
        $this->post($base.'/equipes', ['name' => 'Verts', 'paid_cents' => 10, 'expected_cents' => 20])->assertSessionHasNoErrors();
        $teams = DB::table('teams')->orderBy('id')->pluck('id');
        $this->post($base.'/tirage')->assertSessionHasNoErrors();
        $game = DB::table('games')->first();
        $this->post($base.'/imprevus', ['kind' => 'indisponible', 'field' => $game->field, 'from' => $game->starts_at, 'minutes' => 30])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('games', ['id' => $game->id, 'field' => $game->field]);
        $this->post($base.'/imprevus/valider')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('games', ['id' => $game->id, 'field' => 2]);
        $this->assertDatabaseCount('coach_notifications', 2);
        $this->post('/logout');
        $this->post('/coach', ['code' => $code])->assertRedirect('/coach/effectif');
        $player = ['first_name' => 'Léa', 'last_name' => 'Privé', 'license' => 'LIC-PRIVEE', 'birth_date' => '2012-01-01'];
        $this->post('/equipes/'.$teams[0].'/joueurs', $player)->assertSessionHasNoErrors();
        $this->post('/equipes/'.$teams[1].'/joueurs', $player)->assertForbidden();
        $this->post($base.'/matchs/'.$game->id.'/score', ['home_score' => 1, 'away_score' => 0])->assertRedirect('/login');
        $this->get($public)->assertOk()->assertDontSee('LIC-PRIVEE')->assertDontSee('coach@example.org');
        $vote = ['player_id' => DB::table('players')->value('id')];
        $this->post($public.'/vote', $vote);
        $this->post($public.'/vote', $vote);
        $this->assertDatabaseCount('votes', 1);
        $admin = User::factory()->create();
        $admin->role = 'super_admin';
        $admin->save();
        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->post($base.'/matchs/'.$game->id.'/score', ['home_score' => 1, 'away_score' => 0])->assertForbidden();
    }
}
