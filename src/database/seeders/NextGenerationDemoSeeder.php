<?php
namespace Database\Seeders;
use App\Models\User;
use App\Models\Tournament;
use App\Services\Scheduling;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use DateTimeImmutable;
class NextGenerationDemoSeeder extends Seeder {
 public function run(): void {
  if (app()->environment('production')) {
   if (Tournament::where('slug','20270000-0000-4000-8000-000000000001')->exists()) {
    return;
   }
  }
  DB::transaction(function () {
   $owner=User::firstOrCreate(['email'=>'tournoi-demo@example.test'],['name'=>'Organisateur Démo','password'=>'DemoTournoi2027!']);
   // Only known demonstration accounts and tournament identifiers/names.
   Tournament::where('user_id',$owner->id)->where(function($q){
    $q->whereIn('slug',['20270000-0000-4000-8000-000000000001','20270000-0000-4000-8000-000000000013'])->orWhereIn('name',['Coupe U10 — Préparation','Coupe U10 — Démonstration','Coupe U13 — Terminée']);
   })->delete();
   $oldOwner=User::where('email','demo@example.test')->first();
   if($oldOwner) Tournament::where('user_id',$oldOwner->id)->where('name','Tournoi de démonstration')->delete();
   $day=now()->addDay()->startOfDay();
   $t=Tournament::factory()->create(['user_id'=>$owner->id,'slug'=>'20270000-0000-4000-8000-000000000001','name'=>'Coupe U13','location'=>'Villeurbanne (fictif)','starts_at'=>$day->copy()->setHour(9),'ends_at'=>$day->copy()->setHour(18),'team_count'=>8,'group_count'=>2,'fields_count'=>2,'match_minutes'=>15,'break_minutes'=>5,'win_points'=>3,'draw_points'=>1,'loss_points'=>0,'rules'=>'Démonstration : joueurs et résultats fictifs, sans affiliation aux clubs. Matchs de 15 minutes. Victoire 3 points, nul 1, défaite 0.']);
   $groups=[];$players=[];
   foreach (['AS Buers','Olympique de Vaulx','FC Gerland','AS Saint-Priest','GOAL FC','Éveil de Lyon','FC Vaulx-en-Velin','FC Villefranche Beaujolais'] as $i=>$name) {
    $g=intdiv($i,4); if (!isset($groups[$g])) { $gid=DB::table('groups')->insertGetId(['tournament_id'=>$t->id,'name'=>'Poule '.chr(65+$g)]);$groups[$g]=['id'=>$gid,'teams'=>[]]; }
    $id=DB::table('teams')->insertGetId(['tournament_id'=>$t->id,'group_id'=>$groups[$g]['id'],'name'=>$name,'access_code'=>hash('sha256','DEMO-COACH-'.($i+1)),'manager'=>'Responsable démo '.($i+1),'email'=>'coach'.($i+1).'@example.test','city'=>['Villeurbanne','Vaulx-en-Velin','Lyon','Saint-Priest','Chasselay','Lyon','Vaulx-en-Velin','Villefranche-sur-Saône'][$i],'expected_cents'=>5000,'paid_cents'=>[5000,2500,0][$i%3],'payment_method'=>'Espèces']);
    $groups[$g]['teams'][]=$id;
    foreach (['Adam','Ilyes','Noah','Sami','Yanis','Amir','Léo','Nassim','Hugo','Rayan'] as $j=>$first) { $players[$id][]=DB::table('players')->insertGetId(['team_id'=>$id,'first_name'=>$first,'last_name'=>['Benali','Martin','Diallo','Bernard','Mansouri','Petit','Moreau','Amrani','Robert','Leroy'][($j+$i)%10],'number'=>$j+1,'position'=>['Gardien','Défenseur','Défenseur','Milieu','Milieu','Attaquant','Attaquant','Défenseur','Milieu','Attaquant'][$j]]); }
    DB::table('coach_notifications')->insert(['team_id'=>$id,'message'=>'Bienvenue au tournoi de démonstration. Consultez votre calendrier.','created_at'=>now(),'updated_at'=>now()]);
   }
   $map=[];foreach($groups as $g){$map[$g['id']]=$g['teams'];}
   foreach ((new Scheduling)->generate($map,2,new DateTimeImmutable($t->starts_at),15,5) as $i=>$game) {
    $played=$i<8;$home=[1,2,3,1,2,3,1,2][$i%8];$away=[0,1,0,1,0,1,0,1][$i%8];
    $gid=DB::table('games')->insertGetId($game+['tournament_id'=>$t->id,'played'=>$played,'home_score'=>$played?$home:null,'away_score'=>$played?$away:null]);
    if($played){foreach([[$game['home_team_id'],$home],[$game['away_team_id'],$away]] as [$team,$score]){for($j=0;$j<$score;$j++){DB::table('game_goals')->insert(['game_id'=>$gid,'team_id'=>$team,'player_id'=>$players[$team][$j+1],'minute'=>3+$j]);}} DB::table('score_history')->insert(['game_id'=>$gid,'user_id'=>$owner->id,'home_score'=>$home,'away_score'=>$away,'created_at'=>now()]);}
   }
   $this->command->info('Coupe U13 : 8 équipes, 80 joueurs, 12 matchs dont 8 terminés.');
  });
 }
}
