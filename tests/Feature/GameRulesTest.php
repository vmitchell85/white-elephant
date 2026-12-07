<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\Gift;
use App\Models\Player;
use Database\Seeders\HalfwaySeeder;
use Database\Seeders\LobbySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class GameRulesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Starts a game with players numbered 1..n in the order given.
     *
     * @param  array<int, string>  $names
     */
    protected function startGame(array $names): Game
    {
        $game = Game::current();

        foreach ($names as $name) {
            $game->addPlayer($name);
        }

        foreach ($names as $index => $name) {
            $game->setNumber(Player::where('name', $name)->first(), $index + 1);
        }

        $game->start();

        return $game->refresh();
    }

    protected function player(string $name): Player
    {
        return Player::where('name', $name)->firstOrFail();
    }

    protected function gift(string $name): Gift
    {
        return Gift::where('name', $name)->firstOrFail();
    }

    public function test_host_routes_require_the_password(): void
    {
        config(['app.host_password' => 'elves']);

        $this->get('/host')->assertRedirect('/host/login');
        $this->post('/host/login', ['password' => 'nope'])->assertSessionHasErrors('password');
        $this->post('/host/login', ['password' => 'elves'])->assertRedirect('/host');
        $this->get('/host')->assertOk()->assertSee('Getting ready');
    }

    public function test_draw_assigns_each_player_a_unique_number_and_late_joiners_take_the_next(): void
    {
        $game = Game::current();
        foreach (['Ann', 'Bob', 'Cat', 'Dan'] as $name) {
            $game->addPlayer($name);
        }

        $game->drawNumbers();
        $this->assertEqualsCanonicalizing([1, 2, 3, 4], Player::pluck('number')->all());

        $game->setNumber($this->player('Cat'), 1);
        $this->assertSame(1, $this->player('Cat')->number);
        $this->assertEqualsCanonicalizing([1, 2, 3, 4], Player::pluck('number')->all());

        $game->start();
        $this->assertSame(5, $game->addPlayer('Late')->number);
    }

    public function test_a_steal_gives_the_victim_an_interrupt_turn_and_blocks_steal_back(): void
    {
        $game = $this->startGame(['Ann', 'Bob', 'Cat', 'Dan']);

        $game->open('Mug');
        $this->assertSame('Bob', $game->currentPlayer()->name);

        $game->open('Socks');
        $game->steal($this->gift('Mug'));

        // Cat stole from Ann, so Ann is up before Dan and can't take the mug straight back.
        $this->assertSame('Ann', $game->currentPlayer()->name);
        $this->assertFalse($game->canSteal($this->gift('Mug')));
        $this->assertSame(['Dan'], $game->waitingPlayers()->skip(1)->pluck('name')->all());

        try {
            $game->steal($this->gift('Mug'));
            $this->fail('Steal-back should be refused.');
        } catch (ValidationException) {
        }

        // Ann steals the socks from Bob; now Bob is up and may take the mug.
        $game->steal($this->gift('Socks'));
        $this->assertSame('Bob', $game->currentPlayer()->name);
        $this->assertTrue($game->canSteal($this->gift('Mug')));
        $this->assertCount(2, $game->steal_chain);

        // Bob opens: the chain ends and the main order resumes with Dan.
        $game->open('Candle');
        $this->assertNull($game->steal_chain);
        $this->assertSame('Dan', $game->currentPlayer()->name);
    }

    public function test_a_gift_locks_after_three_steals(): void
    {
        $game = $this->startGame(['Ann', 'Bob', 'Cat', 'Dan', 'Eve']);

        $game->open('Mug');          // Ann
        $game->steal($this->gift('Mug')); // Bob steals (1), Ann up
        $game->open('Socks');        // Ann
        $game->steal($this->gift('Mug')); // Cat steals (2), Bob up
        $game->open('Candle');       // Bob
        $game->steal($this->gift('Mug')); // Dan steals (3), Cat up

        $mug = $this->gift('Mug');
        $this->assertSame(3, $mug->steal_count);
        $this->assertTrue($mug->isLocked());
        $this->assertSame('Dan', $mug->holder->name);

        $this->expectException(ValidationException::class);
        $game->steal($mug);
    }

    public function test_player_one_gets_a_final_swap_after_the_last_gift_is_opened(): void
    {
        $game = $this->startGame(['Ann', 'Bob', 'Cat']);

        $game->open('Mug');
        $game->open('Socks');
        $game->open('Candle');

        $this->assertSame(Game::FINAL_SWAP, $game->status);
        $this->assertSame('Ann', $game->currentPlayer()->name);

        $game->finalSwap($this->gift('Candle'));

        $this->assertSame(Game::FINISHED, $game->status);
        $this->assertSame('Ann', $this->gift('Candle')->holder->name);
        $this->assertSame('Cat', $this->gift('Mug')->holder->name);
    }

    public function test_final_swap_cannot_take_a_locked_gift(): void
    {
        $game = $this->startGame(['Ann', 'Bob', 'Cat', 'Dan', 'Eve']);

        $game->open('Mug');
        $game->steal($this->gift('Mug'));
        $game->open('Socks');
        $game->steal($this->gift('Mug'));
        $game->open('Candle');
        $game->steal($this->gift('Mug'));
        $game->open('Book');
        $game->open('Hat');

        $this->assertSame(Game::FINAL_SWAP, $game->status);
        $this->expectException(ValidationException::class);
        $game->finalSwap($this->gift('Mug'));
    }

    public function test_undo_restores_the_state_before_each_action(): void
    {
        $game = $this->startGame(['Ann', 'Bob', 'Cat']);

        $game->open('Mug');
        $game->open('Socks');
        $game->steal($this->gift('Mug'));

        $game->undo();
        $game->refresh();
        $this->assertSame('Ann', $this->gift('Mug')->holder->name);
        $this->assertSame(0, $this->gift('Mug')->steal_count);
        $this->assertNull($game->steal_chain);
        $this->assertSame('Cat', $game->currentPlayer()->name);

        $game->undo();
        $this->assertNull(Gift::where('name', 'Socks')->first());
        $this->assertSame('Bob', $game->refresh()->currentPlayer()->name);

        $game->open('Scarf');
        $this->assertSame('Bob', $this->gift('Scarf')->holder->name);
    }

    public function test_random_insert_only_lands_among_players_who_have_not_gone(): void
    {
        $game = $this->startGame(['Ann', 'Bob', 'Cat', 'Dan', 'Eve']);
        $game->open('Mug');
        $game->open('Socks');
        $game->steal($this->gift('Mug')); // Cat steals from Ann: Ann (#1) is up, Dan and Eve haven't gone.

        foreach (range(1, 20) as $i) {
            $inserted = $game->insertPlayerRandomly("New {$i}");

            $this->assertGreaterThanOrEqual(4, $inserted->number);
            $this->assertSame('Ann', $game->currentPlayer()->name);
            $this->assertSame([1, 2, 3], [$this->player('Ann')->number, $this->player('Bob')->number, $this->player('Cat')->number]);
            $this->assertSame(range(1, 5 + $i), Player::orderBy('number')->pluck('number')->all());
            $this->assertLessThan($this->player('Eve')->number, $this->player('Dan')->number);
        }

        $game->undo();
        $this->assertSame(range(1, 24), Player::orderBy('number')->pluck('number')->all());
    }

    public function test_seeders_build_the_lobby_and_a_halfway_game(): void
    {
        $this->seed(LobbySeeder::class);
        $game = Game::current();
        $this->assertSame(Game::SETUP, $game->status);
        $this->assertSame(range(1, 25), Player::orderBy('number')->pluck('number')->all());

        $this->seed(HalfwaySeeder::class);
        $game = Game::current();
        $this->assertSame(Game::PLAYING, $game->status);
        $this->assertSame(25, Player::count());
        $this->assertSame(13, Gift::count());
        $this->assertTrue(Gift::all()->contains(fn (Gift $gift) => $gift->isLocked()));
        $this->assertCount(2, $game->steal_chain);
    }

    public function test_reset_clears_the_game_back_to_setup(): void
    {
        config(['app.host_password' => 'elves']);
        $game = $this->startGame(['Ann', 'Bob', 'Cat']);
        $game->rename('Office party');
        $game->open('Mug');
        $game->steal($this->gift('Mug'));

        $this->withSession(['is_host' => true])->post('/host/reset')->assertSessionHas('status');

        $game->refresh();
        $this->assertSame(Game::SETUP, $game->status);
        $this->assertSame('Office party', $game->name);
        $this->assertNull($game->steal_chain);
        $this->assertSame(0, Player::count());
        $this->assertSame(0, Gift::count());
        $this->assertNull($game->undo());
        $this->assertNull($game->addPlayer('Dan')->number);
    }

    public function test_undo_brings_back_a_removed_player(): void
    {
        $game = Game::current();
        $player = $game->addPlayer('Ann');
        $game->removePlayer($player);
        $this->assertSame(0, Player::count());

        $game->undo();
        $this->assertSame('Ann', Player::find($player->id)?->name);
    }

    public function test_host_panel_runs_a_turn_end_to_end(): void
    {
        config(['app.host_password' => 'elves']);
        $this->withSession(['is_host' => true]);

        $this->post('/host/players', ['name' => 'Ann']);
        $this->post('/host/players', ['name' => 'Bob']);
        $this->post('/host/draw');
        $this->post('/host/start');

        $first = Player::where('number', 1)->first();
        $this->post('/host/open', ['gift_name' => 'Mug'])->assertSessionHasNoErrors();
        $this->assertSame($first->id, $this->gift('Mug')->holder_id);

        $this->post('/host/steal/'.$this->gift('Mug')->id)->assertSessionHasNoErrors();
        $this->post('/host/steal/'.$this->gift('Mug')->id)->assertSessionHasErrors('game');

        $this->post('/host/undo')->assertSessionHas('status');
        $this->assertSame($first->id, $this->gift('Mug')->holder_id);

        $this->get('/host')->assertOk()->assertSee('Steal for');
    }
}
