<?php
namespace App\Services;
use App\Events\TournamentUpdated;
use App\Models\Tournament;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class Playoff {
 public function start(Tournament $tournament, int $qualified=2, array $options=[]): void {
  DB::transaction(function() use($tournament,$qualified,$options){
   $tournament=Tournament::whereKey($tournament->id)->lockForUpdate()->firstOrFail();
   $games=DB::table('games')->where('tournament_id',$tournament->id);
   if((clone $games)->where('phase','playoff')->exists()) $this->fail('Les phases finales existent déjà.');
   $groups=(clone $games)->where('phase','group');
   if(!$groups->exists() || (clone $groups)->where('played',false)->exists()) $this->fail('Terminez les poules.');
   $tables=array_values((new Ranking)->tables($tournament)); $seeds=[]; $rest=[];
   foreach($tables as $table) if(count($table)<$qualified) $this->fail('Nombre de qualifiés supérieur à la taille d’une poule.');
   for($i=0;$i<max(array_map('count',$tables));$i++) foreach($tables as $table) if(isset($table[$i])) {if($i<$qualified) $seeds[]=$table[$i]['id']; else $rest[]=$table[$i]['id'];}
   if(count($seeds)<2) $this->fail('Au moins deux qualifiés sont nécessaires.');
   $format=$options['format']??'knockout'; $legs=$options['legs']??'single';
   if(($options['crossing']??'ranking')==='random') {shuffle($seeds);shuffle($rest);}
   if(($options['crossing']??'ranking')==='manual') { $manual=array_map('intval',$options['manual']??[]); $a=$manual;$b=$seeds;sort($a);sort($b);if($a!==$b)$this->fail('Indiquez chaque qualifié exactement une fois.');$seeds=$manual; }
   $this->stage($tournament,$seeds,1,'main',$format,$legs);
   if(count($rest)>1 && ($options['nonqualified']??'exit')!=='exit') $this->stage($tournament,$rest,1,'consolation',($options['nonqualified']==='ranking'?'league':'knockout'),$legs);
   $tournament->final_settings=$options+['qualified'=>$qualified];$tournament->save();
   event(new TournamentUpdated($tournament->slug));
  });
 }
 private function fail(string $message): never {throw ValidationException::withMessages(['playoff'=>$message]);}
 private function stage(Tournament $t,array $teams,int $round,string $track,string $format,string $legs): void {
  $pairs=[];$byes=[];$n=count($teams);
  if($format==='league'){for($i=0;$i<$n;$i++)for($j=$i+1;$j<$n;$j++)$pairs[]=[$teams[$i],$teams[$j]];}
  else { $size=1;while($size<$n)$size*=2;$byes=array_splice($teams,0,$size-$n);while(count($teams)>1)$pairs[]=[array_shift($teams),array_pop($teams)]; }
  $this->schedule($t,$pairs,$round,$track,$format,$legs,$byes);
 }
 private function schedule(Tournament $t,array $pairs,int $round,string $track,string $format,string $legs,array $byes=[]): void {
  $q=DB::table('games')->where('tournament_id',$t->id);$at=Carbon::parse($q->max('ends_at'))->addMinutes($t->break_minutes);
  foreach($pairs as $i=>[$a,$b]) foreach($legs==='double'?[[ $a,$b],[$b,$a]]:[[$a,$b]] as [$home,$away]) {
   $end=$at->copy()->addMinutes($t->match_minutes);if($end->gt(Carbon::parse($t->ends_at)))$this->fail('Prolongez les horaires du tournoi pour accueillir les rencontres finales.');
   $q->insert(['tournament_id'=>$t->id,'phase'=>'playoff','round'=>$round,'final_track'=>$track,'final_format'=>$format,'final_legs'=>$legs,'final_pair'=>$i+1,'home_team_id'=>$home,'away_team_id'=>$away,'field'=>1,'starts_at'=>$at->copy(),'ends_at'=>$end]);$at=$end->copy()->addMinutes($t->break_minutes);
  }
  if($byes) {$settings=$t->final_byes??[];$settings[$track.':'.$round]=$byes;$t->final_byes=$settings;$t->save();}
 }
 public function afterScore(Tournament $t,object $game): void {
  if($game->phase!=='playoff'||$game->final_format==='league'||$game->final_track==='bronze')return;
  $matches=DB::table('games')->where(['tournament_id'=>$t->id,'phase'=>'playoff','round'=>$game->round,'final_track'=>$game->final_track])->orderBy('id')->get();
  if($matches->contains('played',false))return;
  $t->refresh();$winners=$t->final_byes[$game->final_track.':'.$game->round]??[];$losers=[];
  foreach($matches->groupBy(fn($g)=>$g->final_pair??$g->id) as $pair){$first=$pair->first();$a=0;$b=0;foreach($pair as $g){if($g->home_team_id===$first->home_team_id){$a+=$g->home_score;$b+=$g->away_score;}else{$a+=$g->away_score;$b+=$g->home_score;}}if($a===$b)$this->fail('Égalité cumulée : départagez les équipes avant de valider le dernier score.');$winners[]=$a>$b?$first->home_team_id:$first->away_team_id;$losers[]=$a>$b?$first->away_team_id:$first->home_team_id;}
  if(count($winners)<2)return;
  $this->stage($t,$winners,$game->round+1,$game->final_track,'knockout',$game->final_legs);
  if(count($winners)===2&&count($losers)===2&&$game->final_track==='main'&&($t->final_settings['bronze']??false))$this->stage($t,$losers,$game->round+1,'bronze','knockout',$game->final_legs);
 }
}
