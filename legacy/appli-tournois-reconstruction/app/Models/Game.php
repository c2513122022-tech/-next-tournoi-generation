<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Game extends Model {protected $fillable=['tournament_id','group_id','home_team_id','away_team_id','phase','round','starts_at','ends_at','field','home_score','away_score','played'];protected $casts=['starts_at'=>'datetime','ends_at'=>'datetime','played'=>'boolean'];public function home(){return $this->belongsTo(Team::class,'home_team_id');}public function away(){return $this->belongsTo(Team::class,'away_team_id');}public function goals(){return $this->hasMany(GameGoal::class);}}
