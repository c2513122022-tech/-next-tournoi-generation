<?php

namespace App\Policies;

use App\Models\Tournament;
use App\Models\User;

class TournamentPolicy
{
    public function create(User $user): bool
    {
        return $user->role === 'organizer';
    }

    public function manage(User $user, Tournament $tournament): bool
    {
        return $this->create($user) && $user->id === $tournament->user_id;
    }
}
