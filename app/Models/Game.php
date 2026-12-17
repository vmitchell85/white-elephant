<?php

namespace App\Models;

use App\Events\GameUpdated;
use Closure;
use Database\Factories\GameFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * One party's White Elephant game and its rules. Many games share the server;
 * guests reach one by its join code, and its host by its secret host key.
 *
 * The player whose turn it is is never stored: it is always the
 * lowest-numbered player without a gift. Players who have not had a turn yet
 * hold no gift and have the highest numbers, and a steal leaves exactly one
 * earlier player (the victim) without a gift, so the victim acts next and the
 * main order only moves on once someone opens a gift.
 */
#[Fillable(['name', 'code', 'host_key', 'status', 'blocked_gift_id', 'steal_chain', 'show_word_cloud', 'show_numbers', 'show_up_next', 'up_next_count'])]
#[Hidden(['host_key'])]
#[RouteKey('code')]
class Game extends Model
{
    /** @use HasFactory<GameFactory> */
    use HasFactory;

    public const MAX_STEALS = 3;

    /**
     * Letters and digits for join codes, without look-alikes (0/O, 1/I/L).
     */
    public const CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public const CODE_LENGTH = 4;

    /**
     * Games are deleted this many days after they were created.
     */
    public const KEEP_DAYS = 7;

    /**
     * The most players the TV and guest pages list under "Up next".
     */
    public const MAX_UP_NEXT = 10;

    public const SETUP = 'setup';

    public const PLAYING = 'playing';

    public const FINAL_SWAP = 'final_swap';

    public const FINISHED = 'finished';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'steal_chain' => 'array',
            'show_word_cloud' => 'boolean',
            'show_numbers' => 'boolean',
            'show_up_next' => 'boolean',
        ];
    }

    /**
     * Gifts point at players without cascading, so deleting a game removes
     * them first; the database then removes its players and actions.
     */
    protected static function booted(): void
    {
        static::deleting(fn (Game $game) => $game->gifts()->delete());
    }

    /**
     * Start a new game with a fresh join code and host key, and clear out
     * games old enough that their party is long over.
     */
    public static function host(string $name): self
    {
        static::where('created_at', '<', now()->subDays(self::KEEP_DAYS))->get()->each->delete();

        return static::create([
            'name' => $name,
            'code' => static::newCode(),
            'host_key' => Str::random(40),
            'status' => self::SETUP,
            'show_numbers' => false,
        ]);
    }

    /**
     * A join code no other game is using.
     */
    public static function newCode(): string
    {
        do {
            $code = collect(range(1, self::CODE_LENGTH))
                ->map(fn (): string => self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)])
                ->implode('');
        } while (static::where('code', $code)->exists());

        return $code;
    }

    /**
     * The link that signs a browser in as this game's host.
     */
    public function hostUrl(): string
    {
        return route('host', ['game' => $this, 'key' => $this->host_key]);
    }

    /**
     * The public Reverb channel that pings screens when this game changes.
     */
    public function broadcastChannel(): string
    {
        return "game.{$this->code}";
    }

    /**
     * @return HasMany<Player, $this>
     */
    public function players(): HasMany
    {
        return $this->hasMany(Player::class);
    }

    /**
     * @return HasMany<Gift, $this>
     */
    public function gifts(): HasMany
    {
        return $this->hasMany(Gift::class);
    }

    /**
     * @return HasMany<GameAction, $this>
     */
    public function actions(): HasMany
    {
        return $this->hasMany(GameAction::class);
    }

    /**
     * Numbered players without a gift, in turn order. The first one is up now.
     *
     * @return Collection<int, Player>
     */
    public function waitingPlayers(): Collection
    {
        return $this->players()->whereNotNull('number')->whereDoesntHave('gift')->orderBy('number')->get();
    }

    public function currentPlayer(): ?Player
    {
        return match ($this->status) {
            self::PLAYING => $this->waitingPlayers()->first(),
            self::FINAL_SWAP => $this->firstPlayer(),
            default => null,
        };
    }

    public function firstPlayer(): ?Player
    {
        return $this->players()->whereNotNull('number')->orderBy('number')->first();
    }

    /**
     * The question guests are answering right now, if the host asked one.
     *
     * @return HasOne<Poll, $this>
     */
    public function poll(): HasOne
    {
        return $this->hasOne(Poll::class)->latestOfMany();
    }

    /**
     * Ask the room a new question. It replaces any earlier one, and its
     * results stay off the TV until the host shows them. A question that
     * lets guests write in an answer needs no options.
     *
     * @param  array<int, string>  $options
     */
    public function ask(string $question, array $options, bool $allowsWriteIn = false): Poll
    {
        $this->ensure($allowsWriteIn || count($options) >= 2, 'Give at least two answers, or let guests write in their own.');

        $poll = DB::transaction(function () use ($question, $options, $allowsWriteIn) {
            $this->polls()->delete();

            return $this->polls()->create(['question' => $question, 'options' => array_values($options), 'allows_write_in' => $allowsWriteIn]);
        });

        $this->broadcastChange();

        return $poll;
    }

    /**
     * Record a guest's answer to the current question, replacing any earlier answer.
     */
    public function vote(Player $player, int $choice): void
    {
        $poll = $this->poll;
        $this->ensure($poll !== null, 'There is no question to answer right now.');
        $this->ensure(array_key_exists($choice, $poll->options), 'Pick one of the answers.');

        $poll->votes()->updateOrCreate(['player_id' => $player->id], ['choice' => $choice, 'answer' => null, 'counts_as' => null]);
        $this->broadcastChange();
    }

    /**
     * Record an answer a guest typed, replacing any earlier answer. One that
     * reads like an option counts as picking that option.
     */
    public function writeIn(Player $player, string $answer): void
    {
        $poll = $this->poll;
        $this->ensure($poll !== null, 'There is no question to answer right now.');
        $this->ensure($poll->allows_write_in, 'Pick one of the answers.');

        $choice = $poll->optionMatching($answer);
        $poll->votes()->updateOrCreate(['player_id' => $player->id], ['choice' => $choice, 'answer' => $choice === null ? $answer : null, 'counts_as' => null]);
        $this->broadcastChange();
    }

    /**
     * Make these written-in answers count as the host's answer: a new name
     * for a group, the name of another group to combine them with, or an
     * option's name to count them for that option. Every other written-in
     * answer is first pinned to the group it is in now, so the edit can split
     * a group without the rest moving.
     *
     * @param  array<int, int>  $voteIds
     */
    public function editAnswers(array $voteIds, string $answer): void
    {
        $poll = $this->poll;
        $this->ensure($poll !== null, 'There is no question right now.');

        DB::transaction(function () use ($poll, $voteIds, $answer) {
            foreach ($poll->writeInGroups() as $group) {
                $poll->votes()->whereIn('id', $group['votes']->pluck('id'))->update(['counts_as' => $group['label']]);
            }

            $choice = $poll->optionMatching($answer);
            $poll->votes()->whereNull('choice')->whereIn('id', $voteIds)
                ->update($choice === null ? ['counts_as' => $answer] : ['choice' => $choice, 'counts_as' => null]);
        });

        $this->broadcastChange();
    }

    /**
     * Throw out written-in answers, such as ones not fit for the TV. Those guests can answer again.
     *
     * @param  array<int, int>  $voteIds
     */
    public function removeAnswers(array $voteIds): void
    {
        $this->poll?->votes()->whereNull('choice')->whereIn('id', $voteIds)->delete();
        $this->broadcastChange();
    }

    /**
     * Show or hide the current question's results on the TV screens.
     */
    public function showPollResults(bool $show): void
    {
        $this->poll?->update(['show_on_display' => $show]);
        $this->broadcastChange();
    }

    /**
     * Take the current question off guests' phones and the TV.
     */
    public function removePoll(): void
    {
        $this->polls()->delete();
        $this->broadcastChange();
    }

    /**
     * @return HasMany<Poll, $this>
     */
    public function polls(): HasMany
    {
        return $this->hasMany(Poll::class);
    }

    /**
     * Opens, steals, and swaps that still stand, newest first, for guests to read.
     * Player numbers are left out while the host keeps them hidden.
     *
     * @return SupportCollection<int, string>
     */
    public function history(): SupportCollection
    {
        return $this->actions()->whereIn('type', ['open', 'steal', 'swap'])->whereNull('undone_at')->latest('id')->pluck('description')
            ->map(fn (string $line): string => $this->show_numbers ? $line : preg_replace('/#\d+ /', '', $line));
    }

    public function wrappedCount(): int
    {
        return max(0, $this->players()->count() - $this->gifts()->count());
    }

    public function numbersDrawn(): bool
    {
        return $this->players()->whereNotNull('number')->exists();
    }

    public function acceptsPlayers(): bool
    {
        return in_array($this->status, [self::SETUP, self::PLAYING]);
    }

    /**
     * Whether the player who is up may steal this gift right now.
     */
    public function canSteal(Gift $gift): bool
    {
        return $this->status === self::PLAYING
            && ! $gift->isLocked()
            && $gift->id !== $this->blocked_gift_id;
    }

    public function rename(string $name): void
    {
        $this->record('rename', "Event renamed to {$name}", fn () => $this->update(['name' => $name]));
    }

    /**
     * Add a player. Before numbers are drawn they get none. After that they land
     * at a random spot among the players who haven't had a turn yet, never ahead
     * of whoever is up now, and everyone from that spot on moves back one number.
     */
    public function addPlayer(string $name, ?string $guestToken = null): Player
    {
        $this->ensure($this->acceptsPlayers(), 'The game is no longer taking new players.');

        if (! $this->numbersDrawn()) {
            return $this->record('join', "{$name} joined", fn () => $this->players()->create(['name' => $name, 'guest_token' => $guestToken]));
        }

        $last = (int) $this->players()->max('number') + 1;
        $first = match ($this->status) {
            self::SETUP => 1,
            default => $this->waitingPlayers()->skip(1)->first()?->number ?? $last,
        };
        $number = random_int($first, $last);

        return $this->record('join', "{$name} joined at #{$number}", function () use ($name, $guestToken, $number) {
            $this->players()->where('number', '>=', $number)->increment('number');

            return $this->players()->create(['name' => $name, 'number' => $number, 'guest_token' => $guestToken]);
        });
    }

    public function renamePlayer(Player $player, string $name): void
    {
        $this->record('rename', "{$player->name} renamed to {$name}", fn () => $player->update(['name' => $name]));
    }

    public function removePlayer(Player $player): void
    {
        $this->ensure($this->status === self::SETUP, 'Players can only be removed before the game starts.');

        $this->record('remove', "{$player->name} removed", fn () => $player->delete());
    }

    /**
     * Start over: remove every player, gift, question, and logged action, and go back to
     * setup. The event name and display toggles stay. This can't be undone.
     */
    public function reset(): void
    {
        DB::transaction(function () {
            $this->gifts()->delete();
            $this->polls()->delete();
            $this->players()->delete();
            $this->actions()->delete();
            $this->update(['status' => self::SETUP, 'blocked_gift_id' => null, 'steal_chain' => null]);
        });

        $this->refresh()->broadcastChange();
    }

    /**
     * Give every player a random number from 1 to the number of players.
     */
    public function drawNumbers(): void
    {
        $this->ensure($this->status === self::SETUP, 'Numbers can only be drawn before the game starts.');
        $this->ensure($this->players()->exists(), 'Add some players first.');

        $this->record('draw', 'Numbers drawn', function () {
            $players = $this->players()->get()->shuffle()->values();

            foreach ($players as $index => $player) {
                $player->update(['number' => $index + 1]);
            }
        });
    }

    /**
     * Give a player a specific number; whoever had it takes this player's old number.
     */
    public function setNumber(Player $player, int $number): void
    {
        $this->ensure($this->status === self::SETUP, 'Numbers can only be changed before the game starts.');
        $this->ensure($number >= 1, 'Numbers start at 1.');

        $this->record('number', "{$player->name} set to #{$number}", function () use ($player, $number) {
            $this->players()->where('number', $number)->whereKeyNot($player->id)->update(['number' => $player->number]);
            $player->update(['number' => $number]);
        });
    }

    public function start(): void
    {
        $this->ensure($this->status === self::SETUP, 'The game has already started.');
        $this->ensure($this->players()->count() >= 2, 'You need at least 2 players.');
        $this->ensure(! $this->players()->whereNull('number')->exists(), 'Every player needs a number. Draw numbers first.');

        $this->record('start', 'Game started', fn () => $this->update(['status' => self::PLAYING]));
    }

    /**
     * The player who is up opens a wrapped gift. This ends any steal chain and
     * moves the main order on; after the last gift, player 1 gets the final swap.
     */
    public function open(string $giftName): Gift
    {
        $player = $this->currentPlayer();
        $this->ensure($this->status === self::PLAYING && $player !== null, 'Nobody is up to open a gift.');
        $this->ensure($this->wrappedCount() > 0, 'There are no wrapped gifts left.');

        return $this->record('open', "{$player->label()} opened {$giftName}", function () use ($player, $giftName) {
            $gift = $this->gifts()->create([
                'name' => $giftName,
                'holder_id' => $player->id,
                'opened_by_id' => $player->id,
            ]);

            $this->update([
                'blocked_gift_id' => null,
                'steal_chain' => null,
                'status' => $this->waitingPlayers()->isEmpty() ? self::FINAL_SWAP : self::PLAYING,
            ]);

            return $gift;
        });
    }

    /**
     * The player who is up steals an opened gift. The victim is up next and
     * may not take this gift straight back.
     */
    public function steal(Gift $gift): void
    {
        $thief = $this->currentPlayer();
        $this->ensure($this->status === self::PLAYING && $thief !== null, 'Nobody is up to steal.');
        $this->ensure(! $gift->isLocked(), "{$gift->name} is locked after ".self::MAX_STEALS.' steals.');
        $this->ensure($gift->id !== $this->blocked_gift_id, "{$thief->name} can't steal {$gift->name} straight back.");

        $victim = $gift->holder;

        $this->record('steal', "{$thief->label()} stole {$gift->name} from {$victim->label()}", function () use ($gift, $thief, $victim) {
            $gift->update(['holder_id' => $thief->id, 'steal_count' => $gift->steal_count + 1]);

            $this->update([
                'blocked_gift_id' => $gift->id,
                'steal_chain' => [...($this->steal_chain ?? []), [
                    'thief' => $thief->name,
                    'victim' => $victim->name,
                    'gift' => $gift->name,
                ]],
            ]);
        });
    }

    /**
     * Player 1's final move: swap with any unlocked gift, or keep theirs (null).
     */
    public function finalSwap(?Gift $gift): void
    {
        $this->ensure($this->status === self::FINAL_SWAP, 'It is not time for the final swap.');
        $first = $this->firstPlayer();

        if ($gift === null) {
            $this->record('keep', "{$first->label()} kept their gift", fn () => $this->update(['status' => self::FINISHED]));

            return;
        }

        $this->ensure($gift->holder_id !== $first->id, 'That is already their gift.');
        $this->ensure(! $gift->isLocked(), "{$gift->name} is locked after ".self::MAX_STEALS.' steals.');

        $other = $gift->holder;
        $mine = $first->gift;

        $this->record('swap', "{$first->label()} swapped {$mine->name} for {$gift->name} with {$other->label()}", function () use ($gift, $first, $other, $mine) {
            $mine->update(['holder_id' => $other->id]);
            $gift->update(['holder_id' => $first->id, 'steal_count' => $gift->steal_count + 1]);
            $this->update(['status' => self::FINISHED]);
        });
    }

    /**
     * Switch the TV screens between the gift grid and a word cloud of the
     * opened gifts. This only changes the display, so it is not logged for undo.
     */
    public function showWordCloud(bool $show): void
    {
        $this->update(['show_word_cloud' => $show]);
        $this->broadcastChange();
    }

    /**
     * Choose whether the TV screens and guest pages list who's up next, and
     * how many players they list. Display-only, so it is not logged for undo.
     */
    public function showUpNext(bool $show, int $count): void
    {
        $this->update(['show_up_next' => $show, 'up_next_count' => max(1, min($count, self::MAX_UP_NEXT))]);
        $this->broadcastChange();
    }

    /**
     * The players after the current one that the TV screens and guest pages
     * list, as the host's settings allow. Empty outside the main turns.
     *
     * @return Collection<int, Player>
     */
    public function upNext(): Collection
    {
        if ($this->status !== self::PLAYING || ! $this->show_up_next) {
            return new Collection;
        }

        $current = $this->currentPlayer();

        return $this->waitingPlayers()->reject(fn (Player $player) => $player->id === $current?->id)->take($this->up_next_count)->values();
    }

    /**
     * Show or hide players' numbers on the TV screens and guest pages, for
     * example to reveal the draw later. The host panel always shows them.
     * Display-only, so it is not logged for undo.
     */
    public function showNumbers(bool $show): void
    {
        $this->update(['show_numbers' => $show]);
        $this->broadcastChange();
    }

    public function renameGift(Gift $gift, string $name): void
    {
        $this->record('rename', "{$gift->name} renamed to {$name}", fn () => $gift->update(['name' => $name]));
    }

    /**
     * Restore the state from just before the latest action that has not been undone.
     */
    public function undo(): ?GameAction
    {
        $action = $this->actions()->whereNull('undone_at')->latest('id')->first();

        if ($action === null) {
            return null;
        }

        DB::transaction(function () use ($action) {
            $this->restore($action->snapshot);
            $action->update(['undone_at' => now()]);
        });

        $this->refresh()->broadcastChange();

        return $action;
    }

    /**
     * Run a change in a transaction, log it with a snapshot of the state before
     * it, and tell connected screens.
     *
     * @template T
     *
     * @param  Closure(): T  $change
     * @return T
     */
    protected function record(string $type, string $description, Closure $change): mixed
    {
        $result = DB::transaction(function () use ($type, $description, $change) {
            $snapshot = $this->snapshot();
            $result = $change();
            $this->actions()->create(['type' => $type, 'description' => $description, 'snapshot' => $snapshot]);

            return $result;
        });

        $this->refresh()->broadcastChange();

        return $result;
    }

    /**
     * @return array{game: array<string, mixed>, players: array<int, array<string, mixed>>, gifts: array<int, array<string, mixed>>}
     */
    protected function snapshot(): array
    {
        $this->refresh();

        return [
            'game' => $this->only(['name', 'status', 'blocked_gift_id', 'steal_chain']),
            'players' => $this->players()->get()->map->only(['id', 'name', 'number', 'guest_token'])->all(),
            'gifts' => $this->gifts()->get()->map->only(['id', 'name', 'holder_id', 'opened_by_id', 'steal_count'])->all(),
        ];
    }

    /**
     * @param  array{game: array<string, mixed>, players: array<int, array<string, mixed>>, gifts: array<int, array<string, mixed>>}  $snapshot
     */
    protected function restore(array $snapshot): void
    {
        $this->update($snapshot['game']);

        $this->gifts()->whereNotIn('id', array_column($snapshot['gifts'], 'id'))->delete();
        $this->players()->whereNotIn('id', array_column($snapshot['players'], 'id'))->delete();

        $now = now();
        $stamp = fn (array $row): array => [...$row, 'game_id' => $this->id, 'created_at' => $now, 'updated_at' => $now];

        if ($snapshot['players'] !== []) {
            Player::upsert(array_map($stamp, $snapshot['players']), ['id'], ['name', 'number', 'guest_token', 'updated_at']);
        }

        if ($snapshot['gifts'] !== []) {
            Gift::upsert(array_map($stamp, $snapshot['gifts']), ['id'], ['name', 'holder_id', 'opened_by_id', 'steal_count', 'updated_at']);
        }
    }

    protected function broadcastChange(): void
    {
        rescue(fn () => GameUpdated::dispatch($this->broadcastChannel()));
    }

    protected function ensure(bool $condition, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages(['game' => $message]);
        }
    }

    /**
     * Everything the TV screens and guest pages show.
     *
     * @return array<string, mixed>
     */
    public function displayState(): array
    {
        $current = $this->currentPlayer();
        $chain = $this->steal_chain ?? [];
        $person = fn (?Player $player): ?array => $player ? ['number' => $this->show_numbers ? $player->number : null, 'name' => $player->name] : null;

        $banner = null;
        if ($this->status === self::PLAYING && $chain !== []) {
            $steps = collect($chain)->take(-2)->map(fn (array $step): string => "{$step['thief']} stole the {$step['gift']} from {$step['victim']}");
            $last = end($chain);
            $banner = 'Steal in progress: '.(count($chain) > 2 ? '… → ' : '').$steps->implode(' → ')." → {$last['victim']}'s turn (can't take the {$last['gift']} straight back)";
        }

        $prompt = match ($this->status) {
            self::SETUP => 'Scan the code to join. The game starts soon!',
            self::PLAYING => $this->gifts()->exists() ? 'Open a wrapped gift or steal an unlocked one' : 'Open a wrapped gift',
            self::FINAL_SWAP => 'Final swap: keep your gift or swap with any unlocked gift',
            self::FINISHED => 'Game over. Enjoy your gifts!',
        };

        return [
            'name' => $this->name,
            'status' => $this->status,
            'current' => $person($current),
            'prompt' => $prompt,
            'banner' => $banner,
            'up_next' => $this->upNext()->map($person)->all(),
            'show_up_next' => $this->show_up_next,
            'gifts' => $this->gifts()->with('holder')->orderBy('id')->get()->map(fn (Gift $gift): array => [
                'id' => $gift->id,
                'name' => $gift->name,
                'holder' => $person($gift->holder),
                'steals' => $gift->steal_count,
                'locked' => $gift->isLocked(),
                'blocked' => $gift->id === $this->blocked_gift_id,
            ])->all(),
            'wrapped_count' => $this->wrappedCount(),
            'word_cloud' => $this->show_word_cloud,
            'show_numbers' => $this->show_numbers,
            'max_steals' => self::MAX_STEALS,
            'player_count' => $this->players()->count(),
            'poll' => $this->poll?->show_on_display ? ['question' => $this->poll->question, 'results' => $this->poll->results()] : null,
            'code' => $this->code,
            'channel' => $this->broadcastChannel(),
            'join_url' => route('join', $this),
            'qr_url' => route('qr', $this),
            'reverb' => config('broadcasting.connections.reverb.client'),
        ];
    }
}
