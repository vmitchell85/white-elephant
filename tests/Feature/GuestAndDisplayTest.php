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

    protected Game $game;

    protected function setUp(): void
    {
        parent::setUp();

        $this->game = Game::factory()->create();
    }

    public function test_a_guest_joins_and_sees_turns_until_theirs(): void
    {
        $game = $this->game;
        $ann = $game->addPlayer('Ann');
        $game->addPlayer('Bob');
        $game->drawNumbers();
        $game->setNumber($ann->refresh(), 1);
        $game->start();
        $game->showNumbers(true);

        $response = $this->post("/g/{$this->game->code}", ['name' => 'Zoe']);
        $response->assertRedirect("/g/{$this->game->code}/me");
        $token = Player::where('name', 'Zoe')->value('guest_token');
        $this->assertSame(3, Player::where('name', 'Zoe')->value('number'));

        $this->withCookie('guest_token', $token)->get("/g/{$this->game->code}/me")
            ->assertOk()
            ->assertSee('#3')
            ->assertSee('2 turns until yours')
            ->assertSeeInOrder(['Now up', '#1 Ann', 'Up next', '#2 Bob', '#3 You']);

        $game->open('Mug');
        $this->withCookie('guest_token', $token)->get("/g/{$this->game->code}/me")->assertSee('1 turn until yours');

        $game->open('Socks');
        $this->withCookie('guest_token', $token)->get("/g/{$this->game->code}/me")->assertSee("It's your turn!", false);

        // Returning to the join page keeps the same player.
        $this->withCookie('guest_token', $token)->get("/g/{$this->game->code}")->assertRedirect("/g/{$this->game->code}/me");
    }

    public function test_display_state_matches_the_tv_layout(): void
    {
        config(['app.url' => 'https://party.example']);
        $this->app->getProvider(AppServiceProvider::class)->boot();

        $game = $this->game;
        foreach (['Ann', 'Bob', 'Cat', 'Dan', 'Eve'] as $index => $name) {
            $game->addPlayer($name);
        }
        $game->drawNumbers();
        Player::all()->each(fn (Player $p) => $p->update(['number' => ['Ann' => 1, 'Bob' => 2, 'Cat' => 3, 'Dan' => 4, 'Eve' => 5][$p->name]]));
        $game->start();
        $game->open('Mug');
        $game->open('Socks');
        $game->steal($game->gifts()->where('name', 'Mug')->first());

        $this->getJson("/g/{$this->game->code}/api/state")
            ->assertOk()
            ->assertJsonPath('current.name', 'Ann')
            ->assertJsonPath('up_next.0.name', 'Dan')
            ->assertJsonPath('up_next.1.name', 'Eve')
            ->assertJsonCount(2, 'up_next')
            ->assertJsonPath('gifts.0.holder.name', 'Cat')
            ->assertJsonPath('gifts.0.steals', 1)
            ->assertJsonPath('gifts.0.blocked', true)
            ->assertJsonPath('wrapped_count', 3)
            ->assertJsonPath('join_url', "https://party.example/g/{$this->game->code}")
            ->assertJsonPath('banner', "Steal in progress: Cat stole the Mug from Ann → Ann's turn (can't take the Mug straight back)");

        $this->withSession(['hosted_games' => [$this->game->id]])->post("/g/{$this->game->code}/host/word-cloud", ['show' => 1]);
        $this->getJson("/g/{$this->game->code}/api/state")->assertJsonPath('word_cloud', true)->assertJsonPath('current.name', 'Ann');

        $this->get("/g/{$this->game->code}/display")->assertOk();
        $this->get("/g/{$this->game->code}/qr.svg")->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
    }

    public function test_hiding_numbers_hides_them_from_guests_and_screens_only(): void
    {
        $game = $this->game;
        $game->addPlayer('Ann');
        $game->addPlayer('Zoe', 'zoe-token');
        $game->drawNumbers();
        $this->assertFalse($game->show_numbers);
        $this->withCookie('guest_token', 'zoe-token')->get("/g/{$this->game->code}/me")->assertDontSee('number');
        $game->start();

        $this->getJson("/g/{$this->game->code}/api/state")->assertJsonPath('current.number', null)->assertJsonPath('show_numbers', false);
        $zoe = Player::where('name', 'Zoe')->first();
        $this->withCookie('guest_token', 'zoe-token')->get("/g/{$this->game->code}/me")->assertDontSee("#{$zoe->number}");

        $this->withSession(['hosted_games' => [$this->game->id]])->get("/g/{$this->game->code}/host")->assertSee("#{$zoe->number}")
            ->assertSee('<button role="switch" aria-checked="true"', false)->assertSee('Hide order');

        $this->post("/g/{$this->game->code}/host/numbers", ['show' => 1]);
        $this->getJson("/g/{$this->game->code}/api/state")->assertJsonPath('current.number', 1);
        $this->withCookie('guest_token', 'zoe-token')->get("/g/{$this->game->code}/me")->assertSee("#{$zoe->number}");
    }

    public function test_guests_see_gift_statuses_and_the_history_of_plays(): void
    {
        $game = $this->game;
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

        $this->withCookie('guest_token', 'zoe-token')->get("/g/{$this->game->code}/me")
            ->assertOk()
            ->assertSeeInOrder(['Mug', 'You', '●○○', 'Socks', 'Bob', '○○○'])
            ->assertSeeInOrder(['Zoe stole Mug from Ann', 'Bob opened Socks', 'Ann opened Mug'])
            ->assertDontSee('Candle')
            ->assertDontSee('#3')
            ->assertSeeInOrder(['Now up', 'Ann'])
            ->assertDontSee('Up next');

        $game->showNumbers(true);
        $this->withCookie('guest_token', 'zoe-token')->get("/g/{$this->game->code}/me")->assertSee('#3 Zoe stole Mug from #1 Ann');
    }

    public function test_the_host_asks_a_question_and_chooses_whether_the_tv_shows_the_results(): void
    {
        $code = $this->game->code;
        $this->game->addPlayer('Ann', 'ann-token');
        $this->game->addPlayer('Bob', 'bob-token');
        $this->game->addPlayer('Cat', 'cat-token');
        $this->withSession(['hosted_games' => [$this->game->id]]);

        $this->post("/g/{$code}/host/poll", ['question' => 'Best cookie?', 'options' => ['Sugar', '', '  Gingerbread ', 'Sugar', 'Shortbread']])->assertSessionHasNoErrors();
        $this->post("/g/{$code}/host/poll", ['question' => 'Only one?', 'options' => ['Yes', ' ']])->assertSessionHasErrors('game');
        $this->assertSame(['Sugar', 'Gingerbread', 'Shortbread'], $this->game->poll->options);

        $this->withCookie('guest_token', 'ann-token')->get("/g/{$code}/me")->assertSee('Best cookie?')->assertSee('Gingerbread');
        $this->withCookie('guest_token', 'ann-token')->post("/g/{$code}/vote", ['choice' => 0])->assertRedirect("/g/{$code}/me");
        $this->withCookie('guest_token', 'ann-token')->post("/g/{$code}/vote", ['choice' => 1]);
        $this->withCookie('guest_token', 'bob-token')->post("/g/{$code}/vote", ['choice' => 1]);
        $this->withCookie('guest_token', 'cat-token')->post("/g/{$code}/vote", ['choice' => 2]);
        $this->withCookie('guest_token', 'cat-token')->post("/g/{$code}/vote", ['choice' => 3])->assertSessionHasErrors('game');
        $this->withCookie('guest_token', 'not-a-guest')->post("/g/{$code}/vote", ['choice' => 0])->assertRedirect("/g/{$code}");

        // Ann changed her answer, so Sugar has none and Gingerbread has two.
        $this->get("/g/{$code}/host")->assertSeeInOrder(['Best cookie?', '3 of 3 phones answered', 'Sugar', '0', 'Gingerbread', '2 · 67%', 'Shortbread', '1 · 33%']);
        $this->getJson("/g/{$code}/api/state")->assertJsonPath('poll', null);

        $this->post("/g/{$code}/host/poll/display", ['show' => 1]);
        $this->getJson("/g/{$code}/api/state")
            ->assertJsonPath('poll.question', 'Best cookie?')
            ->assertJsonPath('poll.results', [['label' => 'Sugar', 'votes' => 0], ['label' => 'Gingerbread', 'votes' => 2], ['label' => 'Shortbread', 'votes' => 1]]);

        $this->delete("/g/{$code}/host/poll");
        $this->getJson("/g/{$code}/api/state")->assertJsonPath('poll', null);
        $this->withCookie('guest_token', 'ann-token')->get("/g/{$code}/me")->assertDontSee('Best cookie?');
    }

    public function test_the_host_settings_rename_the_game_and_choose_what_up_next_lists(): void
    {
        $game = $this->game;
        foreach (['Ann', 'Bob', 'Cat', 'Dan', 'Eve'] as $name) {
            $game->addPlayer($name, strtolower($name).'-token');
        }
        $game->drawNumbers();
        Player::all()->each(fn (Player $p) => $p->update(['number' => ['Ann' => 1, 'Bob' => 2, 'Cat' => 3, 'Dan' => 4, 'Eve' => 5][$p->name]]));
        $game->start();
        $code = $game->code;
        $this->withSession(['hosted_games' => [$game->id]]);

        $this->getJson("/g/{$code}/api/state")->assertJsonCount(3, 'up_next')->assertJsonPath('up_next.2.name', 'Dan');

        $this->patch("/g/{$code}/host/settings", ['name' => 'Office party', 'show_up_next' => 1, 'up_next_count' => 1])->assertSessionHasNoErrors();
        $this->assertSame('Office party', $game->refresh()->name);
        $this->getJson("/g/{$code}/api/state")->assertJsonCount(1, 'up_next')->assertJsonPath('up_next.0.name', 'Bob')->assertJsonPath('show_up_next', true);
        $this->withCookie('guest_token', 'eve-token')->get("/g/{$code}/me")->assertSeeInOrder(['Now up', 'Ann', 'Up next', 'Bob'])->assertDontSee('Cat');

        // Leaving the switch unchecked hides the list everywhere but the host panel.
        $this->patch("/g/{$code}/host/settings", ['name' => 'Office party', 'up_next_count' => 1]);
        $this->getJson("/g/{$code}/api/state")->assertJsonCount(0, 'up_next')->assertJsonPath('show_up_next', false);
        $this->withCookie('guest_token', 'eve-token')->get("/g/{$code}/me")->assertSeeInOrder(['Now up', 'Ann'])->assertDontSee('Up next');
        $this->get("/g/{$code}/host")->assertSeeInOrder(['Up next', 'Bob', 'Cat', 'Dan', 'Eve']);

        $this->patch("/g/{$code}/host/settings", ['name' => 'Office party', 'up_next_count' => 0])->assertSessionHasErrors('up_next_count');
        $this->patch("/g/{$code}/host/settings", ['name' => 'Office party', 'up_next_count' => Game::MAX_UP_NEXT + 1])->assertSessionHasErrors('up_next_count');
    }
}
