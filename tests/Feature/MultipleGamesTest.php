<?php

namespace Tests\Feature;

use App\Events\GameUpdated;
use App\Models\Game;
use App\Models\GameAction;
use App\Models\Gift;
use App\Models\Player;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class MultipleGamesTest extends TestCase
{
    use RefreshDatabase;

    public function test_anyone_creates_a_game_and_only_its_host_link_unlocks_its_panel(): void
    {
        $otherGame = Game::factory()->create();

        $this->post('/new', ['name' => ''])->assertSessionHasErrors('name');
        $this->assertSame(1, Game::count());

        $response = $this->post('/new', ['name' => 'Office party']);
        $game = Game::latest('id')->first();
        $this->assertMatchesRegularExpression('/^[A-HJKMNP-Z2-9]{4}$/', $game->code);
        $response->assertRedirect($game->hostUrl());

        $this->get($game->hostUrl())->assertRedirect("/g/{$game->code}/host")->assertCookie('host_key', $game->host_key);
        $this->withCookie('host_key', $game->host_key);
        $this->get("/g/{$game->code}/host")->assertOk()->assertSee('Office party')->assertSee($game->code)->assertSee('Your game is ready!');
        $this->get("/g/{$otherGame->code}/host")->assertForbidden();

        // Losing the session (it expired, or another tab restored an older one) doesn't lock the host out.
        $this->flushSession();
        $this->get("/g/{$game->code}/host")->assertOk();

        $this->withCookie('host_key', 'wrong');
        $this->get("/g/{$game->code}/host")->assertForbidden();
        $this->get("/g/{$game->code}/host?key=wrong")->assertForbidden();
        $this->post("/g/{$game->code}/host/players", ['name' => 'Ann'])->assertForbidden();
        $this->assertSame(0, $game->players()->count());
    }

    public function test_guests_find_a_game_by_its_code(): void
    {
        $game = Game::factory()->create(['code' => 'KQ7M']);

        $this->get('/')->assertOk()->assertSee('Join a game')->assertSee('Host a game')
            ->assertSee('<meta property="og:image" content="'.asset('og.jpg').'">', false);
        $this->assertFileExists(public_path('og.jpg'));

        $this->post('/', ['code' => ' kq7m '])->assertRedirect('/g/KQ7M');
        $this->post('/', ['code' => 'ZZZZ'])->assertSessionHasErrors('code');
        $this->get('/g/ZZZZ')->assertNotFound();
        $this->get('/join')->assertRedirect('/');
        $this->getJson('/g/KQ7M/api/state')->assertJsonPath('join_url', url('/g/KQ7M'))->assertJsonPath('channel', 'game.KQ7M')->assertJsonMissingPath('host_key');
    }

    public function test_games_running_at_once_do_not_see_or_touch_each_other(): void
    {
        Event::fake([GameUpdated::class]);
        $party = Game::factory()->create();
        $office = Game::factory()->create();

        $this->post("/g/{$party->code}", ['name' => 'Ann']);
        $party->addPlayer('Bob');
        $party->drawNumbers();
        $party->start();
        $mug = $party->open('Mug');
        $office->addPlayer('Cat');

        // A guest of one game is a stranger to the other.
        $token = $party->players()->where('name', 'Ann')->value('guest_token');
        $this->withCookie('guest_token', $token)->get("/g/{$party->code}/me")->assertOk()->assertSee('Ann');
        $this->withCookie('guest_token', $token)->get("/g/{$office->code}/me")->assertRedirect("/g/{$office->code}");

        // The office host can't act on the party's gifts or players.
        $this->withCookie('host_key', $office->host_key);
        $this->post("/g/{$office->code}/host/steal/{$mug->id}")->assertNotFound();
        $this->delete("/g/{$office->code}/host/players/{$party->players()->first()->id}")->assertNotFound();
        $this->post("/g/{$office->code}/host/final-swap", ['gift_id' => $mug->id])->assertNotFound();
        $this->post("/g/{$party->code}/host/undo")->assertForbidden();

        // Undo in one game leaves the other alone.
        $this->post("/g/{$office->code}/host/undo");
        $this->assertSame(0, $office->players()->count());
        $this->assertSame(2, $party->players()->count());
        $this->assertSame(1, $party->gifts()->count());

        $this->getJson("/g/{$office->code}/api/state")->assertJsonPath('player_count', 0)->assertJsonCount(0, 'gifts');
        Event::assertDispatched(GameUpdated::class, fn (GameUpdated $event) => $event->channel === "game.{$party->code}");
        Event::assertDispatched(GameUpdated::class, fn (GameUpdated $event) => $event->channel === "game.{$office->code}");
    }

    public function test_creating_a_game_deletes_games_older_than_a_week(): void
    {
        $old = Game::factory()->create(['created_at' => now()->subDays(8)]);
        $old->addPlayer('Ann');
        $old->addPlayer('Bob');
        $old->drawNumbers();
        $old->start();
        $old->open('Mug');
        $recent = Game::factory()->create(['created_at' => now()->subDays(6)]);
        $recent->addPlayer('Cat');

        $new = Game::host('New party');

        $this->assertEqualsCanonicalizing([$recent->id, $new->id], Game::pluck('id')->all());
        $this->assertSame(['Cat'], Player::pluck('name')->all());
        $this->assertSame(0, Gift::count());
        $this->assertSame(0, GameAction::where('game_id', $old->id)->count());
    }
}
