<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

class TournamentUpdated implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    public function __construct(public string $slug) {}

    public function broadcastOn(): Channel
    {
        return new Channel('tournoi.'.$this->slug);
    }

    public function broadcastAs(): string
    {
        return 'updated';
    }
}
