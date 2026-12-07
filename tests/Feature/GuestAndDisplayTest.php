<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\Player;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestAndDisplayTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_joins_and_sees_turns_until_theirs(): void
    {
        $game = Game::current();
        $game->addPlayer('Ann');
        $game->addPlayer('Bob');
        $game->drawNumbers();
        $game->start();
        $game->showNumbers(true);

        $response = $this->post('/join', ['name' => 'Zoe']);
        $response->assertRedirect('/me');
        $token = Player::where('name', 'Zoe')->value('guest_token');
        $this->assertSame(3, Player::where('name', 'Zoe')->value('number'));

        $this->withCookie('guest_token', $token)->get('/me')
            ->assertOk()
            ->assertSee('#3')
            ->assertSee('2 turns until yours')
            ->assertSeeInOrder(['Now up', '#1 Ann', 'Up next', '#2 Bob', '#3 You']);

        $game->open('Mug');
        $this->withCookie('guest_token', $token)->get('/me')->assertSee('1 turn until yours');

        $game->open('Socks');
        $this->withCookie('guest_token', $token)->get('/me')->assertSee("It's your turn!", false);

        // Returning to the join page keeps the same player.
        $this->withCookie('guest_token', $token)->get('/join')->assertRedirect('/me');
    }

    public function test_display_state_matches_the_tv_layout(): void
    {
        config(['app.url' => 'https://party.example']);
        $this->app->getProvider(AppServiceProvider::class)->boot();

        $game = Game::current();
        foreach (['Ann', 'Bob', 'Cat', 'Dan', 'Eve'] as $index => $name) {
            $game->addPlayer($name);
        }
        $game->drawNumbers();
        Player::all()->each(fn (Player $p) => $p->update(['number' => ['Ann' => 1, 'Bob' => 2, 'Cat' => 3, 'Dan' => 4, 'Eve' => 5][$p->name]]));
        $game->start();
        $game->open('Mug');
        $game->open('Socks');
        $game->steal($game->gifts()->where('name', 'Mug')->first());

        $this->getJson('/api/state')
            ->assertOk()
            ->assertJsonPath('current.name', 'Ann')
            ->assertJsonPath('up_next.0.name', 'Dan')
            ->assertJsonPath('up_next.1.name', 'Eve')
            ->assertJsonCount(2, 'up_next')
            ->assertJsonPath('gifts.0.holder.name', 'Cat')
            ->assertJsonPath('gifts.0.steals', 1)
            ->assertJsonPath('gifts.0.blocked', true)
            ->assertJsonPath('wrapped_count', 3)
            ->assertJsonPath('join_url', 'https://party.example/join')
            ->assertJsonPath('banner', "Steal in progress: Cat stole the Mug from Ann → Ann's turn (can't take the Mug straight back)");

        config(['app.host_password' => 'elves']);
        $this->withSession(['is_host' => true])->post('/host/word-cloud', ['show' => 1]);
        $this->getJson('/api/state')->assertJsonPath('word_cloud', true)->assertJsonPath('current.name', 'Ann');

        $this->get('/display')->assertOk();
        $this->get('/qr.svg')->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
    }

    public function test_hiding_numbers_hides_them_from_guests_and_screens_only(): void
    {
        $game = Game::current();
        $game->addPlayer('Ann');
        $game->addPlayer('Zoe', 'zoe-token');
        $game->drawNumbers();
        $this->assertFalse($game->show_numbers);
        $this->withCookie('guest_token', 'zoe-token')->get('/me')->assertDontSee('number');
        $game->start();

        $this->getJson('/api/state')->assertJsonPath('current.number', null)->assertJsonPath('show_numbers', false);
        $zoe = Player::where('name', 'Zoe')->first();
        $this->withCookie('guest_token', 'zoe-token')->get('/me')->assertDontSee("#{$zoe->number}");

        config(['app.host_password' => 'elves']);
        $this->withSession(['is_host' => true])->get('/host')->assertSee("#{$zoe->number}")->assertSee('Hidden');

        $this->post('/host/numbers', ['show' => 1]);
        $this->getJson('/api/state')->assertJsonPath('current.number', 1);
        $this->withCookie('guest_token', 'zoe-token')->get('/me')->assertSee("#{$zoe->number}");
    }

    public function test_guests_see_gift_statuses_and_the_history_of_plays(): void
    {
        $game = Game::current();
        $game->addPlayer('Ann');
        $game->addPlayer('Bob');
        $game->addPlayer('Zoe', 'zoe-token');
        $game->drawNumbers();
        Player::all()->each(fn (Player $p) => $p->update(['number' => ['Ann' => 1, 'Bob' => 2, 'Zoe' => 3][$p->name]]));
        $game->start();
        $game->open('Mug');
        $game->open('Socks');
        $game->steal($game->gifts()->where('name', 'Mug')->first());
        $game->open('Candle');
        $game->undo();

        $this->withCookie('guest_token', 'zoe-token')->get('/me')
            ->assertOk()
            ->assertSeeInOrder(['Mug', 'You', '●○○', 'Socks', 'Bob', '○○○'])
            ->assertSeeInOrder(['Zoe stole Mug from Ann', 'Bob opened Socks', 'Ann opened Mug'])
            ->assertDontSee('Candle')
            ->assertDontSee('#3')
            ->assertSeeInOrder(['Now up', 'Ann'])
            ->assertDontSee('Up next');

        $game->showNumbers(true);
        $this->withCookie('guest_token', 'zoe-token')->get('/me')->assertSee('#3 Zoe stole Mug from #1 Ann');
    }

    public function test_guests_vote_on_knowing_their_number_and_everyone_sees_the_results(): void
    {
        config(['app.host_password' => 'elves']);
        Game::current()->addPlayer('Host-added Hal');

        $this->post('/join', ['name' => 'Ann', 'wants_number' => '1'])->assertRedirect('/me');
        $this->post('/join', ['name' => 'Bob', 'wants_number' => '0']);
        $this->post('/join', ['name' => 'Cat', 'wants_number' => '0']);
        $this->post('/join', ['name' => 'Dan']);

        $this->assertTrue(Player::where('name', 'Ann')->value('wants_number'));
        $this->assertNull(Player::where('name', 'Dan')->value('wants_number'));

        $this->getJson('/api/state')->assertJsonPath('number_vote', ['yes' => 1, 'no' => 2]);
        $this->withSession(['is_host' => true])->get('/host')->assertSee('Show 1')->assertSee('Secret 2');

        // Undo removes Dan's and then Cat's join, and Cat's vote with it.
        Game::current()->undo();
        Game::current()->undo();
        $this->getJson('/api/state')->assertJsonPath('number_vote', ['yes' => 1, 'no' => 1]);
    }
}
