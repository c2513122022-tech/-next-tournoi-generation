<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
class CleanOldDemoTournamentsSeeder extends Seeder {
 public function run(): void {
  DB::transaction(function () {
   $keep = DB::table('tournaments')->where('name','Coupe U13')->where('slug','20270000-0000-4000-8000-000000000001')->lockForUpdate()->first();
   if (!$keep) throw new \RuntimeException('Coupe U13 introuvable : aucune suppression.');
   $old = DB::table('tournaments')->where('id','<>',$keep->id)->where(function ($q) {
    $q->whereRaw('LOWER(name) = ?', ['coupe des quais'])->orWhereRaw('LOWER(name) = ?', ['coupe u10'])->orWhereRaw('LOWER(name) LIKE ?', ['coupe u10 %'])->orWhereRaw('LOWER(name) = ?', ['coupe u13 — terminée']);
   });
   $names=(clone $old)->pluck('name');
   $count=$old->delete();
   $this->command->info($count.' ancien(s) tournoi(s) supprimé(s) : '.$names->implode(', '));
   $this->command->info('Coupe U13 conservée sans modification.');
   $this->command->info('Tournois restants : '.DB::table('tournaments')->pluck('name')->implode(', '));
  });
 }
}
