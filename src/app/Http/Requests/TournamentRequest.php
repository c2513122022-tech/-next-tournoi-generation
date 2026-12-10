<?php

namespace App\Http\Requests;

use App\Models\Tournament;
use Illuminate\Foundation\Http\FormRequest;

class TournamentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $tournament = $this->route('tournament');

        return $tournament ? $this->user()->can('manage', $tournament) : $this->user()->can('create', Tournament::class);
    }

    public function messages(): array
    {
        return [
            'ends_at.after' => 'Choisis une fin postérieure au début du tournoi.',
            'group_count.max' => 'Prévois au moins deux équipes par poule.',
            '*.required' => 'Ce champ est obligatoire.',
            '*.between' => 'La valeur doit être comprise entre :min et :max.',
        ];
    }

    public function rules(): array
    {
        return [
            'final_settings'=>'nullable|array', 'final_settings.qualified'=>'required_with:final_settings|integer|min:1|max:128','final_settings.format'=>'required_with:final_settings|in:knockout,league','final_settings.legs'=>'required_with:final_settings|in:single,double','final_settings.crossing'=>'required_with:final_settings|in:ranking,random,manual','final_settings.nonqualified'=>'required_with:final_settings|in:exit,consolation,ranking','final_settings.bronze'=>'boolean',
            'name' => 'required|string|max:150', 'location' => 'required|string|max:200',
            'starts_at' => 'required|date', 'ends_at' => 'required|date|after:starts_at',
            'team_count' => 'required|integer|between:2,128',
            'group_count' => ['required', 'integer', 'min:1', 'max:'.intdiv(min(128, max(0, $this->integer('team_count'))), 2)],
            'fields_count' => 'required|integer|between:1,32',
            'match_minutes' => 'required|integer|between:1,180', 'break_minutes' => 'required|integer|between:0,120',
            'rules' => 'nullable|string|max:10000', 'win_points' => 'required|integer|between:0,99',
            'draw_points' => 'required|integer|between:0,99', 'loss_points' => 'required|integer|between:0,99',
        ];
    }
}
