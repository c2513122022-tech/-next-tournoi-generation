<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class GameGoal extends Model {protected $fillable=['game_id','player_id','team_id','minute'];public function player(){return $this->belongsTo(Player::class);}}
