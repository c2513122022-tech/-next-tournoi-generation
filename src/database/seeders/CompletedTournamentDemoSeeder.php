<?php
namespace Database\Seeders;
use App\Models\User;
use App\Models\Tournament;
use App\Services\Scheduling;
use App\Services\Playoff;
use App\Services\Scoring;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use DateTimeImmutable;
class CompletedTournamentDemoSeeder extends Seeder {
 public function run(): void {
  if (!app()->environment('local','testing')) throw new \RuntimeException('Démo locale uniquement.');
  DB::transaction(function(){
   $owner=User::where('email','tournoi-demo@example.test')->firstOrFail();
   $slug='20270000-0000-4000-8000-000000000013';
   if(Tournament::where('slug',$slug)->exists()) return;
   $day=now()->subDay()->startOfDay();
   $t=Tournament::factory()->create(['user_id'=>$owner->id,'slug'=>$slug,'name'=>'Coupe U13 — Terminée','location'=>'Villeurbanne (fictif)','starts_at'=>$day->copy()->setHour(9),'ends_at'=>$day->copy()->setHour(18)]);
   $map=[];
   for($i=0;$i<8;$i++){
    if($i%4===0){$group=DB::table('groups')->insertGetId(['tournament_id'=>$t->id,'name'=>'Poule '.chr(65+intdiv($i,4))]);}
    $team=DB::table('teams')->insertGetId(['tournament_id'=>$t->id,'group_id'=>$group,'name'=>['AS Buers','Olympique de Vaulx','FC Vaulx-en-Velin','GOAL FC','Éveil de Lyon','FC Gerland','AS Saint-Priest','FC Villefranche Beaujolais'][$i].' U13','access_code'=>hash('sha256','DEMO-U13-'.($i+1))]);
    $map[$group][]=$team;
    for($j=1;$j<=8;$j++) DB::table('players')->insert(['team_id'=>$team,'first_name'=>['Adam','Ilyes','Noah','Sami','Yanis','Amir','Léo','Nassim'][$j-1],'last_name'=>['Benali','Martin','Diallo','Bernard','Mansouri','Petit','Moreau','Amrani'][($j+$i)%8],'number'=>$j,'position'=>['Gardien','Défenseur','Défenseur','Milieu','Milieu','Attaquant','Attaquant','Défenseur'][$j-1]]);
   }
   foreach((new Scheduling)->generate($map,2,new DateTimeImmutable($t->starts_at),15,5) as $i=>$game){$id=DB::table('games')->insertGetId($game+['tournament_id'=>$t->id]);(new Scoring)->record($t,$id,2+$i%3,$i%2,$owner->id);}
   (new Playoff)->start($t);
   while($g=DB::table('games')->where(['tournament_id'=>$t->id,'played'=>false])->orderBy('id')->first()){(new Scoring)->record($t,$g->id,2,1,$owner->id);}
  });
 }
}
