<?php

namespace App\Models;

use Database\Factories\PollFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * A question the host asks the room. Guests answer on their phones, by
 * tapping one of the options or, when allows_write_in is on, by typing their
 * own answer. The results show on the TV only while show_on_display is on.
 */
#[Fillable(['question', 'options', 'allows_write_in', 'show_on_display'])]
class Poll extends Model
{
    /** @use HasFactory<PollFactory> */
    use HasFactory;

    /**
     * How many groups of written-in answers the results list before folding the rest together.
     */
    public const MAX_WRITE_IN_RESULTS = 6;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'options' => 'array',
            'allows_write_in' => 'boolean',
            'show_on_display' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Game, $this>
     */
    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    /**
     * @return HasMany<PollVote, $this>
     */
    public function votes(): HasMany
    {
        return $this->hasMany(PollVote::class);
    }

    /**
     * Each option with how many guests picked it, in the order the host wrote
     * them, then the groups of written-in answers, most popular first.
     *
     * @return array<int, array{label: string, votes: int}>
     */
    public function results(): array
    {
        $counts = $this->votes()->whereNotNull('choice')->selectRaw('choice, count(*) as total')->groupBy('choice')->pluck('total', 'choice');

        $options = collect($this->options)
            ->map(fn (string $label, int $index): array => ['label' => $label, 'votes' => (int) ($counts[$index] ?? 0)]);

        $writeIns = $this->writeInGroups()->map(fn (array $group): array => ['label' => $group['label'], 'votes' => $group['votes']->count()]);

        if ($writeIns->count() > self::MAX_WRITE_IN_RESULTS) {
            $rest = $writeIns->slice(self::MAX_WRITE_IN_RESULTS - 1);
            $writeIns = $writeIns->take(self::MAX_WRITE_IN_RESULTS - 1)
                ->push(['label' => "{$rest->count()} other answers", 'votes' => $rest->sum('votes')]);
        }

        return $options->concat($writeIns)->values()->all();
    }

    /**
     * The written-in answers, most popular first, with answers that read alike
     * counted as one and shown the way most guests spelled it. Answers the
     * host edited only join an answer that matches exactly, so the host's
     * edits stick; new answers from guests still join one that reads alike.
     *
     * @return Collection<int, array{label: string, votes: Collection<int, PollVote>}>
     */
    public function writeInGroups(): Collection
    {
        $votes = $this->votes()->with('player')->whereNull('choice')->orderByRaw('counts_as is null')->orderBy('id')->get();

        $groups = [];
        foreach ($votes as $vote) {
            $key = self::matchKey($vote->counts_as ?? $vote->answer);
            $group = collect($groups)->search(fn (array $group): bool => $group['key'] === $key);

            if ($group === false && $vote->counts_as === null) {
                $group = collect($groups)->search(fn (array $group): bool => self::keysMatch($group['key'], $key));
            }

            if ($group === false) {
                $groups[] = ['key' => $key, 'votes' => collect()];
                $group = array_key_last($groups);
            }

            $groups[$group]['votes']->push($vote);
        }

        return collect($groups)
            ->map(fn (array $group): array => [
                'label' => (string) $group['votes']->map(fn (PollVote $vote): string => $vote->counts_as ?? $vote->answer)->countBy()->sortDesc()->keys()->first(),
                'votes' => $group['votes'],
            ])
            ->sortByDesc(fn (array $group): int => $group['votes']->count())
            ->values();
    }

    /**
     * The option a written-in answer means, so typing "yes!" counts for "Yes".
     */
    public function optionMatching(string $answer): ?int
    {
        $key = self::matchKey($answer);
        $index = collect($this->options)->search(fn (string $option): bool => self::keysMatch(self::matchKey($option), $key));

        return $index === false ? null : $index;
    }

    /**
     * This player's answer, if they gave one.
     */
    public function voteOf(Player $player): ?PollVote
    {
        return $this->votes()->where('player_id', $player->id)->first();
    }

    /**
     * An answer reduced to what matters for comparing it: lowercase letters and
     * digits, without accents, punctuation, a leading "the", "a", or "an", or
     * the plural "s" on longer words.
     */
    protected static function matchKey(string $answer): string
    {
        $words = preg_split('/[^a-z0-9]+/', Str::lower(Str::ascii($answer)), -1, PREG_SPLIT_NO_EMPTY);

        if (count($words) > 1 && in_array($words[0], ['the', 'a', 'an'], true)) {
            array_shift($words);
        }

        return implode(' ', array_map(fn (string $word): string => strlen($word) > 3 ? preg_replace('/(?<!s)s$/', '', $word) : $word, $words));
    }

    /**
     * Whether two answers read alike, forgiving one typo in five letters and
     * at most two after a matching first letter, so "Grinch" and "Grinsh"
     * match but "Hockey" and "Jockey" or "cat" and "hat" don't.
     */
    protected static function keysMatch(string $first, string $second): bool
    {
        if ($first === $second) {
            return true;
        }

        $allowedTypos = min(2, intdiv(min(strlen($first), strlen($second)), 5));

        return $allowedTypos > 0 && $first[0] === $second[0] && levenshtein($first, $second) <= $allowedTypos;
    }
}
