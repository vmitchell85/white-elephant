<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A small "something changed" ping on the game's public `game.{code}` channel.
 * Clients (web pages and the tvOS app) refetch the game's state when they
 * receive it, so the message stays tiny and no queue worker is needed.
 */
class GameUpdated implements ShouldBroadcastNow
{
    use Dispatchable;

    public function __construct(public string $channel) {}

    /**
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [new Channel($this->channel)];
    }

    public function broadcastAs(): string
    {
        return 'game.updated';
    }
}
