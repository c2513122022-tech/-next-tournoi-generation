<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
class Tournament extends Model {
 protected $fillable=['user_id','name','slug','location','starts_at','team_count','teams_per_group','match_minutes','break_minutes','fields_count'];
 protected $casts=['starts_at'=>'datetime'];
 protected static function booted(){static::creating(fn($m)=>$m->slug??=Str::slug($m->name).'-'.Str::lower(Str::random(6)));}
 public function teams(){return $this->hasMany(Team::class);} public function groups(){return $this->hasMany(Group::class);} public function games(){return $this->hasMany(Game::class);}
}
