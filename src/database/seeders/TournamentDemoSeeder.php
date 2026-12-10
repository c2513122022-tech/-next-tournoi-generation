<?php
namespace Database\Seeders;
use App\Models\User;
use App\Models\Tournament;
use App\Services\Scheduling;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use DateTimeImmutable;
class TournamentDemoSeeder extends Seeder {
 public function run(): void {
  if (!app()->environment('local','testing')) { throw new \RuntimeException('Démo locale uniquement.'); }
  DB::transaction(function () {
   $owner=User::firstOrCreate(['email'=>'tournoi-demo@example.test'],['name'=>'Organisateur Démo','password'=>'DemoTournoi2027!']);
   $t=Tournament::where('user_id',$owner->id)->where('slug','20270000-0000-4000-8000-000000000001')->first();
   if ($t) { $this->command->info('Démo déjà présente : aucune donnée écrasée.'); return; }
   $day=now()->addDay()->startOfDay();
   $t=Tournament::factory()->create(['user_id'=>$owner->id,'slug'=>'20270000-0000-4000-8000-000000000001','name'=>'Coupe U10 — Démonstration','location'=>'Villeurbanne (fictif)','starts_at'=>$day->copy()->setHour(9),'ends_at'=>$day->copy()->setHour(18),'team_count'=>8,'group_count'=>2,'fields_count'=>2,'rules'=>'15 minutes par match. Victoire 4 points, nul 2, défaite 1.']);
   $groups=[];$players=[];
   foreach (['AS Buers','Olympique de Vaulx','FC Vaulx-en-Velin','GOAL FC','Éveil de Lyon','FC Gerland','AS Saint-Priest','FC Villefranche Beaujolais'] as $i=>$name) {
    $g=intdiv($i,4); if (!isset($groups[$g])) { $gid=DB::table('groups')->insertGetId(['tournament_id'=>$t->id,'name'=>'Poule '.chr(65+$g)]);$groups[$g]=['id'=>$gid,'teams'=>[]]; }
    $id=DB::table('teams')->insertGetId(['tournament_id'=>$t->id,'group_id'=>$groups[$g]['id'],'name'=>$name,'access_code'=>hash('sha256','DEMO-COACH-'.($i+1)),'manager'=>'Responsable démo '.($i+1),'email'=>'coach'.($i+1).'@example.test','city'=>'Villeurbanne','expected_cents'=>5000,'paid_cents'=>[5000,2500,0][$i%3],'payment_method'=>'Espèces']);
    $groups[$g]['teams'][]=$id;
    foreach (['Adam','Ilyes','Noah','Sami','Yanis','Amir','Léo','Nassim'] as $j=>$first) { $players[$id][]=DB::table('players')->insertGetId(['team_id'=>$id,'first_name'=>$first,'last_name'=>['Benali','Martin','Diallo','Bernard','Mansouri','Petit','Moreau','Amrani'][($j+$i)%8],'number'=>$j+1,'position'=>['Gardien','Défenseur','Défenseur','Milieu','Milieu','Attaquant','Attaquant','Défenseur'][$j]]); }
    DB::table('coach_notifications')->insert(['team_id'=>$id,'message'=>'Bienvenue au tournoi de démonstration. Consultez votre calendrier.','created_at'=>now(),'updated_at'=>now()]);
   }
   $map=[];foreach($groups as $g){$map[$g['id']]=$g['teams'];}
   foreach ((new Scheduling)->generate($map,2,new DateTimeImmutable($t->starts_at),15,5) as $i=>$game) {
    $played=$i<8;$home=$i%3+1;$away=$i%2;
    $gid=DB::table('games')->insertGetId($game+['tournament_id'=>$t->id,'played'=>$played,'home_score'=>$played?$home:null,'away_score'=>$played?$away:null]);
    if($played){foreach([[$game['home_team_id'],$home],[$game['away_team_id'],$away]] as [$team,$score]){for($j=0;$j<$score;$j++){DB::table('game_goals')->insert(['game_id'=>$gid,'team_id'=>$team,'player_id'=>$players[$team][$j+1],'minute'=>3+$j]);}} DB::table('score_history')->insert(['game_id'=>$gid,'user_id'=>$owner->id,'home_score'=>$home,'away_score'=>$away,'created_at'=>now()]);}
   }
   $prep=Tournament::factory()->create(['user_id'=>$owner->id,'name'=>'Coupe U10 — Préparation','location'=>'Villeurbanne (fictif)','team_count'=>4,'group_count'=>1,'fields_count'=>2]);
   foreach (['FC Prépa Nord','FC Prépa Sud','FC Prépa Est'] as $i=>$name) { DB::table('teams')->insert(['tournament_id'=>$prep->id,'name'=>$name,'access_code'=>hash('sha256','DEMO-PREPA-'.($i+1)),'expected_cents'=>5000,'paid_cents'=>0]); }
   DB::table('registrations')->insert(['tournament_id'=>$prep->id,'name'=>'FC Candidat Démo','email'=>'candidat@example.test','status'=>'pending']);
  });
 }
}
