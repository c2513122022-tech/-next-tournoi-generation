<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tournament extends Model
{
    use HasFactory;

    protected $casts = ['final_settings'=>'array','final_byes'=>'array'];
    protected $fillable = ['final_settings', 'name', 'location', 'starts_at', 'ends_at', 'team_count', 'group_count', 'fields_count', 'match_minutes', 'break_minutes', 'rules', 'win_points', 'draw_points', 'loss_points'];
}
