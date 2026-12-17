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
        $game->open('Mug');

        // Bob is up, so the only spot left for a late guest is after him.
        $response = $this->post("/g/{$this->game->code}", ['name' => 'Zoe']);
        $response->assertRedirect("/g/{$this->game->code}/me");
        $token = Player::where('name', 'Zoe')->value('guest_token');
        $this->assertSame(3, Player::where('name', 'Zoe')->value('number'));

        $this->withCookie('guest_token', $token)->get("/g/{$this->game->code}/me")
            ->assertOk()
            ->assertSee('#3')
            ->assertSee('1 turn until yours')
            ->assertSeeInOrder(['Now up', '#2 Bob', 'Up next', '#3 You']);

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

        $this->withCookie('host_key', $this->game->host_key)->post("/g/{$this->game->code}/host/word-cloud", ['show' => 1]);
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

        $this->withCookie('host_key', $this->game->host_key)->get("/g/{$this->game->code}/host")->assertSee("#{$zoe->number}")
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
        $this->withCookie('host_key', $this->game->host_key);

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

    public function test_guests_write_in_answers_and_answers_that_read_alike_count_together(): void
    {
        $code = $this->game->code;
        $this->withCookie('host_key', $this->game->host_key);
        $write = fn (string $token, array $input) => $this->withCookie('guest_token', $token)->post("/g/{$code}/vote", $input);
        foreach (['ann', 'bob', 'cat', 'dan', 'eve', 'fay'] as $name) {
            $this->game->addPlayer(ucfirst($name), "{$name}-token");
        }

        $this->post("/g/{$code}/host/poll", ['question' => 'Nothing to pick?', 'options' => []])->assertSessionHasErrors('game');
        $this->post("/g/{$code}/host/poll", ['question' => 'Yes or no?', 'options' => ['Yes', 'No']]);
        $write('ann-token', ['answer' => 'Maybe'])->assertSessionHasErrors('game');

        $this->post("/g/{$code}/host/poll", ['question' => 'Best Christmas movie?', 'options' => ['Elf'], 'allows_write_in' => 1])->assertSessionHasNoErrors();
        $write('ann-token', ['answer' => 'The Grinch'])->assertRedirect("/g/{$code}/me");
        $write('bob-token', ['answer' => 'grinch!']);
        $write('cat-token', ['answer' => 'Grinsh']);
        $write('dan-token', ['answer' => ' elf ']);
        $write('eve-token', ['answer' => 'Up']);
        $write('fay-token', ['answer' => 'Us']);
        $write('fay-token', ['choice' => 0]);
        $write('eve-token', ['answer' => ''])->assertSessionHasErrors('answer');

        // A typo and "The" still count for the Grinch, "elf" counts for the Elf option, and two-letter answers need to match exactly.
        $this->post("/g/{$code}/host/poll/display", ['show' => 1]);
        $this->getJson("/g/{$code}/api/state")->assertJsonPath('poll.results', [
            ['label' => 'Elf', 'votes' => 2],
            ['label' => 'The Grinch', 'votes' => 3],
            ['label' => 'Up', 'votes' => 1],
        ]);
        $this->get("/g/{$code}/host")->assertSeeInOrder(['6 of 6 phones answered', 'Elf', '2 · 33%', 'The Grinch', '3 · 50%', 'Up', '1 · 17%']);
        $this->withCookie('guest_token', 'bob-token')->get("/g/{$code}/me")->assertSeeInOrder(['Elf', '✓ The Grinch', 'Up', 'Or write your own']);

        // Past six groups of written-in answers, the least popular fold into one row.
        $this->game->ask('Favorite cookie?', [], true);
        foreach (['ann' => 'Sugar', 'bob' => 'sugar', 'cat' => 'Oatmeal', 'dan' => 'Ginger', 'eve' => 'Lemon', 'fay' => 'Mint'] as $name => $answer) {
            $write("{$name}-token", ['answer' => $answer]);
        }
        foreach (['Gus' => 'Fudge', 'Hal' => 'Toffee'] as $name => $answer) {
            $this->game->writeIn($this->game->addPlayer($name), $answer);
        }
        $this->assertSame([
            ['label' => 'Sugar', 'votes' => 2],
            ['label' => 'Oatmeal', 'votes' => 1],
            ['label' => 'Ginger', 'votes' => 1],
            ['label' => 'Lemon', 'votes' => 1],
            ['label' => 'Mint', 'votes' => 1],
            ['label' => '2 other answers', 'votes' => 2],
        ], $this->game->refresh()->poll->results());
    }

    public function test_the_host_renames_combines_splits_and_removes_written_in_answers(): void
    {
        $code = $this->game->code;
        $this->withCookie('host_key', $this->game->host_key);
        $game = $this->game;
        $game->ask('Best Christmas movie?', ['Elf'], true);
        $answers = ['Ann' => 'Home Alone', 'Bob' => 'home alone 2', 'Cat' => 'Grinch', 'Dan' => 'The Grinch', 'Eve' => 'Christmas Vacation', 'Fay' => 'Xmas Vacation', 'Gus' => 'Elf movie', 'Hal' => 'Something rude'];
        foreach ($answers as $name => $answer) {
            $game->writeIn($game->addPlayer($name), $answer);
        }
        $votes = fn (string ...$names): array => $game->poll->votes()->whereIn('player_id', $game->players()->whereIn('name', $names)->pluck('id'))->pluck('id')->all();

        $this->get("/g/{$code}/host/poll/answers")->assertOk()->assertSeeInOrder(['Home Alone', '2 guests', 'Ann', 'Bob', 'wrote “home alone 2”']);

        $this->patch("/g/{$code}/host/poll/answers", ['votes' => $votes('Bob'), 'answer' => 'Home Alone 2'])->assertSessionHasNoErrors();
        $this->patch("/g/{$code}/host/poll/answers", ['votes' => $votes('Fay'), 'answer' => 'Christmas Vacation']);
        $this->patch("/g/{$code}/host/poll/answers", ['votes' => $votes('Cat', 'Dan'), 'answer' => 'How the Grinch Stole Christmas']);
        $this->patch("/g/{$code}/host/poll/answers", ['votes' => $votes('Gus'), 'answer' => 'elf']);
        $this->delete("/g/{$code}/host/poll/answers", ['votes' => $votes('Hal')]);

        // After the edits, "home alone" joins Home Alone rather than the split-off sequel, and a typo still joins Christmas Vacation.
        $game->writeIn($game->addPlayer('Ivy'), 'home alone');
        $game->writeIn($game->addPlayer('Jay'), 'Christmas Vacaton');

        $this->assertSame([
            ['label' => 'Elf', 'votes' => 1],
            ['label' => 'Christmas Vacation', 'votes' => 3],
            ['label' => 'Home Alone', 'votes' => 2],
            ['label' => 'How the Grinch Stole Christmas', 'votes' => 2],
            ['label' => 'Home Alone 2', 'votes' => 1],
        ], $game->refresh()->poll->results());
        $this->assertNull($game->poll->voteOf($game->players()->where('name', 'Hal')->first()));

        $this->withCookie('host_key', '')->get("/g/{$code}/host/poll/answers")->assertForbidden();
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
        $this->withCookie('host_key', $game->host_key);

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
