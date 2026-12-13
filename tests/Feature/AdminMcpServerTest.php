<?php

namespace Tests\Feature;

use App\Mcp\AdminMcpServer;
use App\Models\Game;
use BackofficeMcp\Tools\CountTool;
use BackofficeMcp\Tools\QueryTool;
use BackofficeMcp\Tools\SchemaTool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\Fluent\AssertableJson;
use Tests\TestCase;

class AdminMcpServerTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_whitelisted_column_exists_in_the_database(): void
    {
        AdminMcpServer::tool(SchemaTool::class)
            ->assertOk()
            ->assertStructuredContent(fn (AssertableJson $json) => $json
                ->has('resources', 6)
                ->has('resources.games')
                ->has('resources.players')
                ->has('resources.gifts')
                ->has('resources.game_actions')
                ->has('resources.polls')
                ->has('resources.poll_votes'))
            ->assertDontSee('unknown')
            ->assertDontSee('host_key')
            ->assertDontSee('guest_token')
            ->assertDontSee('snapshot');
    }

    public function test_the_agent_reads_a_game_with_its_players_but_never_their_secrets(): void
    {
        $game = Game::host('Office party');
        $game->addPlayer('Ann', 'ann-guest-token');
        $game->addPlayer('Bob');

        AdminMcpServer::tool(QueryTool::class, ['resource' => 'games', 'filter' => ['code' => $game->code], 'include' => ['players', 'actions']])
            ->assertOk()
            ->assertStructuredContent(fn (AssertableJson $json) => $json
                ->where('returned', 1)
                ->where('rows.0.name', 'Office party')
                ->has('rows.0.players', 2)
                ->has('rows.0.actions', 2)
                ->etc())
            ->assertDontSee($game->host_key)
            ->assertDontSee('ann-guest-token');
    }

    public function test_a_gift_holder_is_read_through_the_players_whitelist(): void
    {
        $game = $this->startedGame();
        $game->open('Candle');

        AdminMcpServer::tool(QueryTool::class, ['resource' => 'gifts', 'include' => ['holder', 'openedBy']])
            ->assertOk()
            ->assertStructuredContent(fn (AssertableJson $json) => $json
                ->where('rows.0.name', 'Candle')
                ->where('rows.0.holder.name', 'Ann')
                ->where('rows.0.openedBy.name', 'Ann')
                ->etc())
            ->assertDontSee('ann-guest-token');
    }

    public function test_the_agent_cannot_filter_sort_or_select_on_secret_columns(): void
    {
        $game = Game::host('Office party');

        AdminMcpServer::tool(QueryTool::class, ['resource' => 'games', 'filter' => ['host_key' => $game->host_key]])->assertHasErrors();
        AdminMcpServer::tool(QueryTool::class, ['resource' => 'games', 'fields' => ['host_key']])->assertHasErrors();
        AdminMcpServer::tool(QueryTool::class, ['resource' => 'players', 'filter' => ['guest_token' => 'ann-guest-token']])->assertHasErrors();
        AdminMcpServer::tool(QueryTool::class, ['resource' => 'players', 'sort' => ['guest_token']])->assertHasErrors();
        AdminMcpServer::tool(QueryTool::class, ['resource' => 'game_actions', 'fields' => ['snapshot']])->assertHasErrors();
        AdminMcpServer::tool(QueryTool::class, ['resource' => 'users'])->assertHasErrors();
    }

    public function test_the_agent_counts_rows_within_one_game(): void
    {
        $game = $this->startedGame();
        Game::host('Other party')->addPlayer('Zed');

        AdminMcpServer::tool(CountTool::class, ['resource' => 'players', 'filter' => ['game_id' => $game->id]])
            ->assertOk()
            ->assertStructuredContent(fn (AssertableJson $json) => $json->where('count', 2)->etc());

        AdminMcpServer::tool(CountTool::class, ['resource' => 'game_actions', 'filter' => ['game_id' => $game->id, 'type' => 'join']])
            ->assertOk()
            ->assertStructuredContent(fn (AssertableJson $json) => $json->where('count', 2)->etc());
    }

    public function test_the_agent_reads_a_poll_with_its_votes(): void
    {
        $game = $this->startedGame();
        $poll = $game->ask('Best gift?', ['Candle', 'Socks']);
        $game->vote($game->players()->where('name', 'Ann')->first(), 1);
        $game->vote($game->players()->where('name', 'Bob')->first(), 1);

        AdminMcpServer::tool(QueryTool::class, ['resource' => 'polls', 'filter' => ['game_id' => $game->id], 'include' => ['votes'], 'counts' => ['votes']])
            ->assertOk()
            ->assertStructuredContent(fn (AssertableJson $json) => $json
                ->where('rows.0.id', $poll->id)
                ->where('rows.0.options', ['Candle', 'Socks'])
                ->where('rows.0.votes_count', 2)
                ->where('rows.0.votes.0.choice', 1)
                ->etc());
    }

    public function test_the_endpoint_rejects_requests_without_the_right_token(): void
    {
        $this->postJson('/mcp/admin', $this->ping())->assertUnauthorized();
        $this->postJson('/mcp/admin', $this->ping(), ['Authorization' => 'Bearer wrong'])->assertUnauthorized();
        $this->get('/mcp/admin')->assertUnauthorized();
    }

    public function test_the_endpoint_answers_a_tool_call_with_the_token(): void
    {
        $this->startedGame();

        $this->postJson('/mcp/admin', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/call',
            'params' => ['name' => 'count', 'arguments' => ['resource' => 'players']],
        ], ['Authorization' => 'Bearer '.config('backoffice-mcp.servers.admin.auth.token')])
            ->assertOk()
            ->assertJsonPath('result.structuredContent.count', 2);
    }

    private function startedGame(): Game
    {
        $game = Game::host('Office party');
        $game->addPlayer('Ann', 'ann-guest-token');
        $game->addPlayer('Bob');
        $game->drawNumbers();
        $game->players()->where('name', 'Ann')->first()->update(['number' => 1]);
        $game->players()->where('name', 'Bob')->first()->update(['number' => 2]);
        $game->start();

        return $game;
    }

    /**
     * @return array{jsonrpc: string, id: int, method: string}
     */
    private function ping(): array
    {
        return ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping'];
    }
}
