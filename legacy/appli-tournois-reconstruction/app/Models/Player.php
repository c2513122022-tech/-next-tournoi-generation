<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Player extends Model {protected $fillable=['team_id','first_name','last_name','number','position'];public function team(){return $this->belongsTo(Team::class);}}
