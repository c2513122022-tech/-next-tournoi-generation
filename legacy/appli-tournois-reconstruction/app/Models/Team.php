<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Team extends Model {protected $fillable=['tournament_id','group_id','name','access_code'];public function tournament(){return $this->belongsTo(Tournament::class);}public function group(){return $this->belongsTo(Group::class);}public function players(){return $this->hasMany(Player::class);}}
