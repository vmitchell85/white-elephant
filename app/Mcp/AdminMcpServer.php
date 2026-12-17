<?php

namespace App\Mcp;

use App\Models\Game;
use App\Models\GameAction;
use App\Models\Gift;
use App\Models\Player;
use App\Models\Poll;
use App\Models\PollVote;
use BackofficeMcp\Filter;
use BackofficeMcp\McpServer;
use BackofficeMcp\Resource;

/**
 * Read-only access to the games for an AI agent. Secrets that let someone act
 * in a game (host keys, guest tokens, and the undo snapshots that hold guest
 * tokens) are left out of the whitelist, so the agent can never read them.
 */
class AdminMcpServer extends McpServer
{
    protected string $name = 'White Elephant Admin';

    protected string $description = 'The White Elephant gift-exchange database. Each game is one party, found by its join code; players take turns opening or stealing gifts, and hosts can ask the room questions (polls). The application is the vmitchell85/white-elephant repository.';

    protected function resources(): array
    {
        return [
            Resource::for(Game::class)
                ->columns('id', 'code', 'name', 'status', 'blocked_gift_id', 'steal_chain', 'show_word_cloud', 'show_numbers', 'show_up_next', 'up_next_count', 'created_at', 'updated_at')
                ->filter('code', Filter::Exact)
                ->filter('name', Filter::Partial)
                ->filter('status', Filter::Exact)
                ->filter('created_at', Filter::Operator)
                ->sorts('id', 'created_at', 'updated_at')
                ->include('players', 'players')
                ->include('gifts', 'gifts')
                ->include('actions', 'game_actions')
                ->include('polls', 'polls'),

            Resource::for(Player::class)
                ->columns('id', 'game_id', 'name', 'number', 'created_at', 'updated_at')
                ->filter('game_id', Filter::Exact)
                ->filter('name', Filter::Partial)
                ->sorts('id', 'number', 'created_at')
                ->include('game', 'games')
                ->include('gift', 'gifts'),

            Resource::for(Gift::class)
                ->columns('id', 'game_id', 'name', 'holder_id', 'opened_by_id', 'steal_count', 'created_at', 'updated_at')
                ->filter('game_id', Filter::Exact)
                ->filter('name', Filter::Partial)
                ->filter('holder_id', Filter::Exact)
                ->filter('steal_count', Filter::Operator)
                ->sorts('id', 'steal_count', 'created_at')
                ->include('game', 'games')
                ->include('holder', 'players')
                ->include('openedBy', 'players'),

            Resource::for(GameAction::class)
                ->columns('id', 'game_id', 'type', 'description', 'undone_at', 'created_at')
                ->filter('game_id', Filter::Exact)
                ->filter('type', Filter::Exact)
                ->filter('description', Filter::Partial)
                ->filter('created_at', Filter::Operator)
                ->sorts('id', 'created_at')
                ->include('game', 'games'),

            Resource::for(Poll::class)
                ->columns('id', 'game_id', 'question', 'options', 'allows_write_in', 'show_on_display', 'created_at', 'updated_at')
                ->filter('game_id', Filter::Exact)
                ->sorts('id', 'created_at')
                ->include('game', 'games')
                ->include('votes', 'poll_votes'),

            Resource::for(PollVote::class)
                ->columns('id', 'poll_id', 'player_id', 'choice', 'answer', 'counts_as', 'created_at', 'updated_at')
                ->filter('poll_id', Filter::Exact)
                ->filter('player_id', Filter::Exact)
                ->sorts('id', 'created_at'),
        ];
    }
}
