<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A small "something changed" ping on the public `game` channel. Clients
 * (web pages and the tvOS app) refetch /api/state when they receive it, so the
 * message stays tiny and no queue worker is needed.
 */
class GameUpdated implements ShouldBroadcastNow
{
    use Dispatchable;

    public function __construct(public int $gameId) {}

    /**
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [new Channel('game')];
    }

    public function broadcastAs(): string
    {
        return 'game.updated';
    }
}
